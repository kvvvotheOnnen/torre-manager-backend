<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\InstalacionExtra;
use App\Models\PagoReserva as PagoReservaModel;
use App\Models\Proyecto;
use App\Models\Reserva;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Features\Pagos\Domain\Contracts\PasarelaWebpay;
use Features\Pagos\Domain\Entities\ResultadoTransaccionWebpay;
use Features\Pagos\Domain\Entities\TransaccionWebpayIniciada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ReservasPagosTest extends TestCase
{
    use RefreshDatabase;

    private FakePasarelaWebpayReservas $pasarela;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasarela = new FakePasarelaWebpayReservas;
        $this->app->instance(PasarelaWebpay::class, $this->pasarela);
        config(['transbank.frontend_result_url' => 'https://app.test/pago/resultado']);
    }

    public function test_precio_de_referencia_solo_lo_edita_el_administrador(): void
    {
        [$proyecto, , , $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $conserje = $this->usuarioConRol('conserje', $proyecto);
        $headers = $this->cabecera($proyecto);

        Sanctum::actingAs($conserje);
        $this->putJson("/api/reservas/espacios/{$espacio->getKey()}/precio-referencia", [
            'precio_referencia' => '30.000',
        ], $headers)->assertForbidden();

        Sanctum::actingAs($admin);
        $this->putJson("/api/reservas/espacios/{$espacio->getKey()}/precio-referencia", [
            'precio_referencia' => '30.000',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('espacio.precio_referencia', 30000);

        $this->assertDatabaseHas('instalaciones_extra', [
            'id' => $espacio->getKey(),
            'precio_referencia' => 30000,
        ]);

        $this->getJson('/api/reservas/espacios', $headers)
            ->assertOk()
            ->assertJsonPath('espacios.0.precio_referencia', 30000);
    }

    public function test_aprobacion_con_monto_formateado_crea_plazo_de_pago(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $headers = $this->cabecera($proyecto);
        $reservaId = $this->crearReserva($proyecto, $unidad, $propietario, $espacio);

        Sanctum::actingAs($admin);
        $this->postJson("/api/reservas/{$reservaId}/aprobar", [
            'monto' => '30.000',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('reserva.estado', 'aprobada')
            ->assertJsonPath('reserva.monto', 30000)
            ->assertJsonPath('reserva.estado_pago', 'pendiente');

        $this->assertDatabaseHas('reservas', [
            'id' => $reservaId,
            'monto' => 30000,
            'estado_pago' => 'pendiente',
            'precio_referencia' => 25000,
        ]);

        $reserva = Reserva::query()->findOrFail($reservaId);
        $this->assertNotNull($reserva->pago_expira_en);
        $this->assertTrue($reserva->pago_expira_en->between(now()->addHours(6), now()->addHours(8)));

        Sanctum::actingAs($propietario);
        $this->getJson('/api/reservas/mis-reservas', $headers)
            ->assertOk()
            ->assertJsonPath('reservas.0.puede_pagar', true);
    }

    public function test_aprobacion_con_monto_cero_mantiene_flujo_sin_pago(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $headers = $this->cabecera($proyecto);
        $reservaId = $this->crearReserva($proyecto, $unidad, $propietario, $espacio);

        Sanctum::actingAs($admin);
        $this->postJson("/api/reservas/{$reservaId}/aprobar", [
            'monto' => 0,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('reserva.estado', 'aprobada')
            ->assertJsonPath('reserva.estado_pago', null)
            ->assertJsonPath('reserva.puede_pagar', false);

        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $propietario->getKey(),
            'titulo' => 'Reserva aprobada',
        ]);
    }

    public function test_residente_inicia_pago_y_webpay_aprobado_confirma_reserva(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $headers = $this->cabecera($proyecto);
        $reservaId = $this->crearReservaAprobada($proyecto, $unidad, $propietario, $espacio);

        Sanctum::actingAs($propietario);
        $response = $this->postJson("/api/reservas/{$reservaId}/pagar", [], $headers)
            ->assertCreated()
            ->assertJsonPath('monto', 30000);

        $this->assertStringContainsString(
            '/api/pagos/reservas/redirigir/',
            (string) $response->json('redirect_url'),
        );
        $this->assertDatabaseHas('reservas_pagos', [
            'reserva_id' => $reservaId,
            'monto' => 30000,
            'estado' => 'iniciado',
        ]);

        $pago = PagoReservaModel::query()->firstOrFail();
        $this->pasarela->resultado = $this->resultado(true, 30000);
        $this->post('/api/pagos/reservas/retorno', ['token_ws' => $pago->token_ws])
            ->assertOk()
            ->assertSee('Pago aprobado')
            ->assertSee('window.close', false)
            ->assertSee('Volver a la aplicación');

        $this->assertDatabaseHas('reservas_pagos', [
            'id' => $pago->getKey(),
            'estado' => 'aprobado',
        ]);
        $this->assertDatabaseHas('reservas', [
            'id' => $reservaId,
            'estado' => 'aprobada',
            'estado_pago' => 'aprobado',
        ]);
        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $propietario->getKey(),
            'titulo' => 'Reserva confirmada',
        ]);

        $this->postJson("/api/reservas/{$reservaId}/cancelar", [], $headers)
            ->assertStatus(422);
    }

    public function test_pago_rechazado_permite_reintento_y_mantiene_dia_bloqueado(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $headers = $this->cabecera($proyecto);
        $reservaId = $this->crearReservaAprobada($proyecto, $unidad, $propietario, $espacio);

        Sanctum::actingAs($propietario);
        $this->postJson("/api/reservas/{$reservaId}/pagar", [], $headers)->assertCreated();
        $pago = PagoReservaModel::query()->firstOrFail();
        $this->pasarela->resultado = $this->resultado(false, 30000);
        $this->post('/api/pagos/reservas/retorno', ['token_ws' => $pago->token_ws])
            ->assertOk()
            ->assertSee('Pago rechazado')
            ->assertSee('Volver a la aplicación');

        $this->assertDatabaseHas('reservas', [
            'id' => $reservaId,
            'estado' => 'aprobada',
            'estado_pago' => 'rechazado',
        ]);

        $this->postJson("/api/reservas/{$reservaId}/pagar", [], $headers)->assertCreated();
    }

    public function test_comando_expira_pago_vencido_y_libera_el_dia(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $reservaId = $this->crearReservaAprobada($proyecto, $unidad, $propietario, $espacio, [
            'pago_expira_en' => now()->subHour(),
        ]);

        $this->artisan('reservas:expirar-pagos')->assertSuccessful();

        $this->assertDatabaseHas('reservas', [
            'id' => $reservaId,
            'estado' => 'expirada',
            'estado_pago' => 'expirado',
        ]);

        Sanctum::actingAs($propietario);
        $reserva = Reserva::query()->findOrFail($reservaId);
        $fecha = $reserva->fecha->format('Y-m-d');
        $response = $this->getJson(
            "/api/reservas/espacios/{$espacio->getKey()}/calendario?anio=".$reserva->fecha->format('Y').'&mes='.$reserva->fecha->format('n'),
            $this->cabecera($proyecto),
        )->assertOk();

        $dias = collect($response->json('dias'))->keyBy('fecha');
        $this->assertSame('disponible', $dias[$fecha]['estado']);
    }

    /** @return array{0: Proyecto, 1: UnidadPrincipal, 2: User, 3: InstalacionExtra} */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create([
            'modulos' => ['infraestructura', 'instalaciones_extra'],
        ]);
        $agrupacion = Agrupacion::factory()->create(['proyecto_id' => $proyecto->getKey()]);
        $unidad = UnidadPrincipal::factory()->create(['agrupacion_id' => $agrupacion->getKey()]);
        $propietario = $this->usuarioConRol('propietario', $proyecto);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'tipo_vinculo' => 'propietario',
            'fecha_inicio' => now()->subYear()->format('Y-m-d'),
            'es_actual' => true,
        ]);
        $espacio = InstalacionExtra::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'nombre' => 'Quincho',
            'capacidad' => 20,
            'precio_referencia' => 25000,
            'reservable' => true,
            'requiere_aprobacion' => true,
            'dias_anticipacion' => 30,
        ]);

        return [$proyecto, $unidad, $propietario, $espacio];
    }

    private function usuarioConRol(string $rol, Proyecto $proyecto): User
    {
        $usuario = User::factory()->create([
            'rol' => $rol,
            'proyecto_id' => $proyecto->getKey(),
        ]);
        $usuario->proyectos()->attach($proyecto, ['rol' => $rol, 'estado' => 'activo']);

        return $usuario;
    }

    private function crearReserva(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        User $propietario,
        InstalacionExtra $espacio,
    ): string {
        Sanctum::actingAs($propietario);

        return $this->postJson('/api/reservas', [
            'instalacion_extra_id' => $espacio->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'fecha' => now()->addDays(5)->format('Y-m-d'),
            'cantidad_personas' => 4,
            'motivo' => 'Cumpleaños familiar en el quincho.',
            'nombre_responsable' => 'Martín Pérez',
            'acepta_terminos' => true,
        ], $this->cabecera($proyecto))->assertCreated()->json('reserva.id');
    }

    /** @param array<string, mixed> $cambios */
    private function crearReservaAprobada(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        User $propietario,
        InstalacionExtra $espacio,
        array $cambios = [],
    ): string {
        $id = $this->crearReserva($proyecto, $unidad, $propietario, $espacio);
        $admin = $this->usuarioConRol('administrador', $proyecto);

        Sanctum::actingAs($admin);
        $this->postJson("/api/reservas/{$id}/aprobar", ['monto' => 30000], $this->cabecera($proyecto))
            ->assertOk();

        if ($cambios !== []) {
            Reserva::query()->whereKey($id)->update($cambios);
        }

        return $id;
    }

    private function resultado(bool $aprobado, int $monto): ResultadoTransaccionWebpay
    {
        return new ResultadoTransaccionWebpay(
            aprobado: $aprobado,
            responseCode: $aprobado ? 0 : -1,
            estadoTransbank: $aprobado ? 'AUTHORIZED' : 'FAILED',
            monto: $monto,
            buyOrder: 'RS-TEST',
            sessionId: 'S-TEST',
            authorizationCode: $aprobado ? '123456' : null,
            paymentTypeCode: 'VN',
            installmentsNumber: 0,
            cardLast4: '6623',
            vci: 'TSY',
            transaccionEn: now()->toIso8601String(),
            payload: ['response_code' => $aprobado ? 0 : -1],
        );
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}

final class FakePasarelaWebpayReservas implements PasarelaWebpay
{
    public ?ResultadoTransaccionWebpay $resultado = null;

    public function iniciar(
        string $buyOrder,
        string $sessionId,
        int $monto,
        string $returnUrl,
    ): TransaccionWebpayIniciada {
        return new TransaccionWebpayIniciada(
            token: 'TOKEN-'.strtoupper(bin2hex(random_bytes(6))),
            url: 'https://webpay.test/pagar',
        );
    }

    public function confirmar(string $token): ResultadoTransaccionWebpay
    {
        return $this->resultado ?? new ResultadoTransaccionWebpay(
            aprobado: true,
            responseCode: 0,
            estadoTransbank: 'AUTHORIZED',
            monto: 30000,
            buyOrder: 'RS-TEST',
            sessionId: 'S-TEST',
            authorizationCode: '123456',
            paymentTypeCode: 'VN',
            installmentsNumber: 0,
            cardLast4: '6623',
            vci: 'TSY',
            transaccionEn: now()->toIso8601String(),
        );
    }
}
