<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\PagoGastoComun;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Features\GastosComunes\Domain\Contracts\PasarelaWebpay;
use Features\GastosComunes\Domain\Entities\ResultadoTransaccionWebpay;
use Features\GastosComunes\Domain\Entities\TransaccionWebpayIniciada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GastosComunesPagosTest extends TestCase
{
    use RefreshDatabase;

    private FakePasarelaWebpay $pasarela;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasarela = new FakePasarelaWebpay;
        $this->app->instance(PasarelaWebpay::class, $this->pasarela);
        config(['transbank.frontend_result_url' => 'https://app.test/pago/resultado']);
    }

    public function test_residente_inicia_pago_de_su_boleta(): void
    {
        [$proyecto, $unidades, $residente] = $this->estructuraConResidente();
        $this->configurarYGenerar($proyecto);
        $boleta = BoletaGastoComun::query()
            ->whereIn('unidad_principal_id', $unidades->pluck('id')->all())
            ->firstOrFail();

        Sanctum::actingAs($residente);

        $response = $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$boleta->getKey()}/pagar",
            [],
            $this->cabecera($proyecto),
        );

        $response->assertCreated()
            ->assertJsonPath('monto', 52500);

        $this->assertStringContainsString(
            '/api/pagos/webpay/redirigir/',
            (string) $response->json('redirect_url'),
        );
        $this->assertDatabaseHas('gastos_comunes_pagos', [
            'boleta_id' => $boleta->getKey(),
            'monto' => 52500,
            'estado' => 'iniciado',
        ]);
    }

    public function test_no_permite_pagar_boleta_ya_pagada(): void
    {
        [$proyecto, $unidades, $residente] = $this->estructuraConResidente();
        $this->configurarYGenerar($proyecto);
        $boleta = BoletaGastoComun::query()
            ->whereIn('unidad_principal_id', $unidades->pluck('id')->all())
            ->firstOrFail();
        $boleta->update(['estado' => 'pagada']);

        Sanctum::actingAs($residente);

        $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$boleta->getKey()}/pagar",
            [],
            $this->cabecera($proyecto),
        )->assertUnprocessable();
    }

    public function test_redireccion_html_envia_token_a_webpay(): void
    {
        [$proyecto, $unidades, $residente] = $this->estructuraConResidente();
        $this->configurarYGenerar($proyecto);
        $boleta = BoletaGastoComun::query()
            ->whereIn('unidad_principal_id', $unidades->pluck('id')->all())
            ->firstOrFail();

        Sanctum::actingAs($residente);
        $response = $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$boleta->getKey()}/pagar",
            [],
            $this->cabecera($proyecto),
        )->assertCreated();

        $token = PagoGastoComun::query()->firstOrFail()->token_ws;

        $this->get('/api/pagos/webpay/redirigir/'.$token)
            ->assertOk()
            ->assertSee('name="token_ws"', false)
            ->assertSee($token, false)
            ->assertSee('https://webpay.test/pagar', false);
    }

    public function test_pago_aprobado_marca_boleta_y_registra_pago(): void
    {
        [$proyecto, $unidades, $residente] = $this->estructuraConResidente();
        $this->configurarYGenerar($proyecto);
        $boleta = BoletaGastoComun::query()
            ->whereIn('unidad_principal_id', $unidades->pluck('id')->all())
            ->firstOrFail();

        Sanctum::actingAs($residente);
        $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$boleta->getKey()}/pagar",
            [],
            $this->cabecera($proyecto),
        )->assertCreated();

        $pago = PagoGastoComun::query()->firstOrFail();
        $this->pasarela->resultado = $this->resultado(aprobado: true);

        $response = $this->post('/api/pagos/webpay/retorno', [
            'token_ws' => $pago->token_ws,
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('estado=aprobado', (string) $response->headers->get('Location'));
        $this->assertDatabaseHas('gastos_comunes_pagos', [
            'id' => $pago->getKey(),
            'estado' => 'aprobado',
            'response_code' => 0,
            'card_last4' => '6623',
        ]);
        $this->assertDatabaseHas('gastos_comunes_boletas', [
            'id' => $boleta->getKey(),
            'estado' => 'pagada',
        ]);
    }

    public function test_pago_rechazado_no_marca_boleta(): void
    {
        [$proyecto, $unidades, $residente] = $this->estructuraConResidente();
        $this->configurarYGenerar($proyecto);
        $boleta = BoletaGastoComun::query()
            ->whereIn('unidad_principal_id', $unidades->pluck('id')->all())
            ->firstOrFail();

        Sanctum::actingAs($residente);
        $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$boleta->getKey()}/pagar",
            [],
            $this->cabecera($proyecto),
        )->assertCreated();

        $pago = PagoGastoComun::query()->firstOrFail();
        $this->pasarela->resultado = $this->resultado(aprobado: false);

        $response = $this->post('/api/pagos/webpay/retorno', [
            'token_ws' => $pago->token_ws,
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('estado=rechazado', (string) $response->headers->get('Location'));
        $this->assertDatabaseHas('gastos_comunes_pagos', [
            'id' => $pago->getKey(),
            'estado' => 'rechazado',
        ]);
        $this->assertDatabaseHas('gastos_comunes_boletas', [
            'id' => $boleta->getKey(),
            'estado' => 'pendiente',
        ]);
    }

    public function test_cancelacion_se_registra_sin_marcar_boleta(): void
    {
        [$proyecto, $unidades, $residente] = $this->estructuraConResidente();
        $this->configurarYGenerar($proyecto);
        $boleta = BoletaGastoComun::query()
            ->whereIn('unidad_principal_id', $unidades->pluck('id')->all())
            ->firstOrFail();

        Sanctum::actingAs($residente);
        $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$boleta->getKey()}/pagar",
            [],
            $this->cabecera($proyecto),
        )->assertCreated();

        $pago = PagoGastoComun::query()->firstOrFail();

        $response = $this->post('/api/pagos/webpay/retorno', [
            'TBK_TOKEN' => $pago->token_ws,
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('estado=cancelado', (string) $response->headers->get('Location'));
        $this->assertDatabaseHas('gastos_comunes_pagos', [
            'id' => $pago->getKey(),
            'estado' => 'cancelado',
        ]);
    }

    public function test_visor_admin_lista_pagos_y_estado_cuenta_residente(): void
    {
        [$proyecto, $unidades, $residente, $admin] = $this->estructuraConResidente(conAdmin: true);
        $this->configurarYGenerar($proyecto);
        $boleta = BoletaGastoComun::query()
            ->whereIn('unidad_principal_id', $unidades->pluck('id')->all())
            ->firstOrFail();

        Sanctum::actingAs($residente);
        $this->postJson(
            "/api/residente/gastos-comunes/boletas/{$boleta->getKey()}/pagar",
            [],
            $this->cabecera($proyecto),
        )->assertCreated();

        $pago = PagoGastoComun::query()->firstOrFail();
        $this->pasarela->resultado = $this->resultado(aprobado: true);
        $this->post('/api/pagos/webpay/retorno', ['token_ws' => $pago->token_ws]);

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/gastos-comunes/pagos', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(1, 'pagos')
            ->assertJsonPath('pagos.0.estado', 'aprobado');

        $this->getJson('/api/admin/gastos-comunes/metricas', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('metricas.unidades_pagadas', 1)
            ->assertJsonPath('metricas.monto_recaudado', 52500);

        Sanctum::actingAs($residente);
        $this->getJson('/api/residente/gastos-comunes/estado-cuenta', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('multas.total', 0)
            ->assertJsonPath('atrasos.total', 0)
            ->assertJsonPath('pagos.0.estado', 'aprobado')
            ->assertJsonPath('resumen.total_pagado', 52500);
    }

    /** @return array{0: Proyecto, 1: Collection<int, UnidadPrincipal>, 2: User, 3?: User} */
    private function estructuraConResidente(bool $conAdmin = false): array
    {
        $proyecto = Proyecto::factory()->create(['modulos' => []]);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidades = collect([
            UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => 'Torre A-101']),
            UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => 'Torre A-102']),
        ]);

        $residente = User::factory()->create(['rol' => 'residente']);
        $residente->proyectos()->attach($proyecto, ['rol' => 'residente', 'estado' => 'activo']);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidades->first()->getKey(),
            'usuario_id' => $residente->getKey(),
            'tipo_vinculo' => 'residente',
            'fecha_inicio' => now()->toDateString(),
            'es_actual' => true,
        ]);

        $resultado = [$proyecto, $unidades, $residente];

        if ($conAdmin) {
            $admin = User::factory()->administrador()->create(['proyecto_id' => $proyecto->getKey()]);
            $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);
            $resultado[] = $admin;
        }

        return $resultado;
    }

    private function configurarYGenerar(Proyecto $proyecto): void
    {
        $admin = User::factory()->administrador()->create(['proyecto_id' => $proyecto->getKey()]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);
        Sanctum::actingAs($admin);

        $this->putJson('/api/admin/gastos-comunes/configuracion', [
            'dia_generacion' => 5,
            'tasa_fondo_reserva' => 0.05,
            'tasa_interes_mora' => 0,
            'tarifa_m3_agua_caliente' => 0,
            'tarifas' => [
                ['clasificacion_id' => null, 'alicuota' => 0.5],
            ],
        ], $this->cabecera($proyecto))->assertOk();

        $this->putJson('/api/admin/gastos-comunes/periodos/2026-12', [
            'total_gastos_ordinarios' => 100000,
            'total_gastos_extraordinarios' => 0,
        ], $this->cabecera($proyecto))->assertOk();

        $this->postJson('/api/admin/gastos-comunes/periodos/2026-12/generar', [], $this->cabecera($proyecto))
            ->assertOk();
    }

    private function resultado(bool $aprobado): ResultadoTransaccionWebpay
    {
        return new ResultadoTransaccionWebpay(
            aprobado: $aprobado,
            responseCode: $aprobado ? 0 : -1,
            estadoTransbank: $aprobado ? 'AUTHORIZED' : 'FAILED',
            monto: 52500,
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

final class FakePasarelaWebpay implements PasarelaWebpay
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
            monto: 52500,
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
