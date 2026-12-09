<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\BoletaGastoComunMulta;
use App\Models\MultaGastoComun;
use App\Models\PagoGastoComun;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Features\Pagos\Domain\Contracts\PasarelaWebpay;
use Features\Pagos\Domain\Entities\ResultadoTransaccionWebpay;
use Features\Pagos\Domain\Entities\TransaccionWebpayIniciada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GastosComunesMultasTest extends TestCase
{
    use RefreshDatabase;

    private FakePasarelaWebpayMultas $pasarela;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasarela = new FakePasarelaWebpayMultas;
        $this->app->instance(PasarelaWebpay::class, $this->pasarela);
        config(['transbank.frontend_result_url' => 'https://app.test/pago/resultado']);
    }

    public function test_admin_crea_multa_y_aparece_en_listado(): void
    {
        [$proyecto, $unidad, , $admin] = $this->estructura();

        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/gastos-comunes/multas', [
            'unidad_principal_id' => $unidad->getKey(),
            'monto' => 30000,
            'motivo' => 'Ruidos molestos',
        ], $this->cabecera($proyecto))
            ->assertCreated()
            ->assertJsonPath('multa.monto', 30000)
            ->assertJsonPath('multa.estado', 'pendiente')
            ->assertJsonPath('multa.unidad_principal_id', (string) $unidad->getKey());

        $this->getJson('/api/admin/gastos-comunes/multas', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(1, 'multas')
            ->assertJsonPath('multas.0.motivo', 'Ruidos molestos');
    }

    public function test_no_permite_multa_de_unidad_de_otro_proyecto(): void
    {
        [$proyecto, , , $admin] = $this->estructura();

        $otroProyecto = Proyecto::factory()->create(['modulos' => []]);
        $otraAgrupacion = Agrupacion::factory()->for($otroProyecto)->create();
        $otraUnidad = UnidadPrincipal::factory()->for($otraAgrupacion)->create();

        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/gastos-comunes/multas', [
            'unidad_principal_id' => $otraUnidad->getKey(),
            'monto' => 30000,
            'motivo' => 'Ajeno',
        ], $this->cabecera($proyecto))
            ->assertStatus(422);

        $this->assertSame(0, MultaGastoComun::query()->count());
    }

    public function test_valida_el_rango_del_monto_de_la_multa(): void
    {
        [$proyecto, $unidad, , $admin] = $this->estructura();

        Sanctum::actingAs($admin);

        foreach ([0, 99, 10_000_001] as $monto) {
            $this->postJson('/api/admin/gastos-comunes/multas', [
                'unidad_principal_id' => $unidad->getKey(),
                'monto' => $monto,
                'motivo' => 'Fuera de rango',
            ], $this->cabecera($proyecto))->assertStatus(422);
        }

        $this->assertSame(0, MultaGastoComun::query()->count());

        foreach ([100, 10_000_000] as $monto) {
            $this->postJson('/api/admin/gastos-comunes/multas', [
                'unidad_principal_id' => $unidad->getKey(),
                'monto' => $monto,
                'motivo' => 'Monto válido',
            ], $this->cabecera($proyecto))->assertCreated();
        }

        $this->assertSame(2, MultaGastoComun::query()->count());
    }

    public function test_generacion_incluye_multa_en_boleta_sin_sumar_al_gasto(): void
    {
        [$proyecto, $unidad, $residente, $admin] = $this->estructura();

        $multa = $this->crearMulta($proyecto, $admin, $unidad, 30000, 'Ruidos molestos');

        $this->generarPeriodo($proyecto, $admin, '2026-12');

        $this->assertDatabaseHas('gastos_comunes_boletas', [
            'unidad_principal_id' => $unidad->getKey(),
            'monto_multas' => 30000,
            'total_a_pagar' => 100000,
        ]);

        $presentacion = BoletaGastoComunMulta::query()->firstOrFail();
        $this->assertSame((string) $multa->getKey(), (string) $presentacion->multa_id);
        $this->assertSame(1, (int) $presentacion->orden_presentacion);
        $this->assertSame('vigente', $presentacion->estado);

        Sanctum::actingAs($residente);

        $this->getJson('/api/residente/gastos-comunes/estado-cuenta', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('boletas.0.monto_multas', 30000)
            ->assertJsonPath('boletas.0.total_con_multas', 130000)
            ->assertJsonPath('boletas.0.puede_pagar_solo_gasto', true)
            ->assertJsonPath('multas.total', 30000)
            ->assertJsonPath('resumen.total_pendiente', 130000);
    }

    public function test_pago_solo_gasto_y_pago_gasto_con_multa(): void
    {
        [$proyecto, $unidad, $residente, $admin] = $this->estructura();

        $multa = $this->crearMulta($proyecto, $admin, $unidad, 30000, 'Ruidos molestos');
        $this->generarPeriodo($proyecto, $admin, '2026-12');
        $boleta = BoletaGastoComun::query()->firstOrFail();

        Sanctum::actingAs($residente);

        $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$boleta->getKey()}/pagar",
            ['incluir_multas' => false],
            $this->cabecera($proyecto),
        )->assertCreated()->assertJsonPath('monto', 100000);

        $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$boleta->getKey()}/pagar",
            ['incluir_multas' => true],
            $this->cabecera($proyecto),
        )->assertCreated()->assertJsonPath('monto', 130000);

        $pago = PagoGastoComun::query()
            ->where('incluye_multas', true)
            ->firstOrFail();

        $this->assertSame(30000, (int) $pago->monto_multas);
        $this->assertContains((string) $multa->getKey(), array_map('strval', (array) $pago->multa_ids));

        $this->pasarela->resultado = $this->resultado(aprobado: true);
        $this->post('/api/pagos/webpay/retorno', ['token_ws' => $pago->token_ws]);

        $this->assertDatabaseHas('gastos_comunes_multas', [
            'id' => $multa->getKey(),
            'estado' => 'pagada',
        ]);
    }

    public function test_multa_es_obligatoria_en_cuarta_presentacion(): void
    {
        [$proyecto, $unidad, $residente, $admin] = $this->estructura();

        $multa = $this->crearMulta($proyecto, $admin, $unidad, 30000, 'Ruidos molestos');

        foreach (['2026-12', '2027-01', '2027-02', '2027-03'] as $periodo) {
            $this->generarPeriodo($proyecto, $admin, $periodo);
        }

        $this->assertSame(
            4,
            BoletaGastoComunMulta::query()->where('multa_id', $multa->getKey())->count(),
        );

        $ultima = BoletaGastoComun::query()
            ->whereHas('periodo', fn ($query) => $query->where('periodo', '2027-03'))
            ->firstOrFail();

        $anteriores = BoletaGastoComun::query()
            ->where('unidad_principal_id', $unidad->getKey())
            ->where('id', '!=', $ultima->getKey())
            ->get();

        foreach ($anteriores as $boleta) {
            $this->assertSame(0, (int) $boleta->monto_multas);
        }

        Sanctum::actingAs($residente);

        $this->getJson('/api/residente/gastos-comunes/estado-cuenta', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('boletas.0.puede_pagar_solo_gasto', false)
            ->assertJsonPath('multas.total', 30000);

        $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$ultima->getKey()}/pagar",
            ['incluir_multas' => false],
            $this->cabecera($proyecto),
        )->assertStatus(422);

        $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$ultima->getKey()}/pagar",
            ['incluir_multas' => true],
            $this->cabecera($proyecto),
        )->assertCreated()->assertJsonPath('monto', 130000);
    }

    public function test_eliminar_multa_pendiente_recalcula_boleta_y_registra_historial(): void
    {
        [$proyecto, $unidad, $residente, $admin] = $this->estructura();

        $multa = $this->crearMulta($proyecto, $admin, $unidad, 30000, 'Ruidos molestos');
        $this->generarPeriodo($proyecto, $admin, '2026-12');

        Sanctum::actingAs($admin);

        $this->deleteJson(
            "/api/admin/gastos-comunes/multas/{$multa->getKey()}",
            [],
            $this->cabecera($proyecto),
        )->assertOk();

        $this->assertDatabaseHas('gastos_comunes_multas', [
            'id' => $multa->getKey(),
            'estado' => 'eliminada',
            'eliminada_por' => $admin->getKey(),
        ]);

        $this->assertDatabaseHas('gastos_comunes_boletas', [
            'unidad_principal_id' => $unidad->getKey(),
            'monto_multas' => 0,
            'total_a_pagar' => 100000,
        ]);

        $this->getJson('/api/admin/gastos-comunes/multas', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(0, 'multas');

        $this->getJson('/api/admin/gastos-comunes/multas/historial', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('multas.0.estado', 'eliminada')
            ->assertJsonPath('multas.0.creado_por', $admin->nombre)
            ->assertJsonPath('multas.0.eliminada_por', $admin->nombre);

        Sanctum::actingAs($residente);

        $this->getJson('/api/residente/gastos-comunes/estado-cuenta', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('multas.total', 0)
            ->assertJsonPath('resumen.total_pendiente', 100000);
    }

    public function test_no_elimina_multa_ya_pagada(): void
    {
        [$proyecto, $unidad, , $admin] = $this->estructura();

        $multa = $this->crearMulta($proyecto, $admin, $unidad, 30000, 'Ruidos molestos');
        MultaGastoComun::query()->whereKey($multa->getKey())->update(['estado' => 'pagada']);

        Sanctum::actingAs($admin);

        $this->deleteJson(
            "/api/admin/gastos-comunes/multas/{$multa->getKey()}",
            [],
            $this->cabecera($proyecto),
        )->assertStatus(422);

        $this->assertDatabaseHas('gastos_comunes_multas', [
            'id' => $multa->getKey(),
            'estado' => 'pagada',
        ]);
    }

    /**
     * @return array{0: Proyecto, 1: UnidadPrincipal, 2: User, 3: User}
     */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create(['modulos' => []]);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidad = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => 'Torre A-101']);

        $residente = User::factory()->create(['rol' => 'residente']);
        $residente->proyectos()->attach($proyecto, ['rol' => 'residente', 'estado' => 'activo']);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $residente->getKey(),
            'tipo_vinculo' => 'residente',
            'fecha_inicio' => now()->toDateString(),
            'es_actual' => true,
        ]);

        $admin = User::factory()->administrador()->create(['proyecto_id' => $proyecto->getKey()]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return [$proyecto, $unidad, $residente, $admin];
    }

    private function crearMulta(
        Proyecto $proyecto,
        User $admin,
        UnidadPrincipal $unidad,
        int $monto,
        string $motivo,
    ): MultaGastoComun {
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/gastos-comunes/multas', [
            'unidad_principal_id' => $unidad->getKey(),
            'monto' => $monto,
            'motivo' => $motivo,
        ], $this->cabecera($proyecto))->assertCreated();

        return MultaGastoComun::query()->latest('id')->firstOrFail();
    }

    private function generarPeriodo(Proyecto $proyecto, User $admin, string $periodo): void
    {
        Sanctum::actingAs($admin);

        $this->putJson('/api/admin/gastos-comunes/configuracion', [
            'dia_generacion' => 5,
            'tasa_fondo_reserva' => 0,
            'tasa_interes_mora' => 0,
            'tarifa_m3_agua_caliente' => 0,
            'tarifas' => [
                ['clasificacion_id' => null, 'alicuota' => 1],
            ],
        ], $this->cabecera($proyecto))->assertOk();

        $this->putJson("/api/admin/gastos-comunes/periodos/{$periodo}", [
            'total_gastos_ordinarios' => 100000,
            'total_gastos_extraordinarios' => 0,
        ], $this->cabecera($proyecto))->assertOk();

        $this->postJson(
            "/api/admin/gastos-comunes/periodos/{$periodo}/generar",
            [],
            $this->cabecera($proyecto),
        )->assertOk();
    }

    private function resultado(bool $aprobado): ResultadoTransaccionWebpay
    {
        return new ResultadoTransaccionWebpay(
            aprobado: $aprobado,
            responseCode: $aprobado ? 0 : -1,
            estadoTransbank: $aprobado ? 'AUTHORIZED' : 'FAILED',
            monto: 130000,
            buyOrder: 'GC-TEST',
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

final class FakePasarelaWebpayMultas implements PasarelaWebpay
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
            monto: 130000,
            buyOrder: 'GC-TEST',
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
