<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\ClasificacionUnidad;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GastosComunesConfiguracionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_obtiene_configuracion_con_clasificaciones_y_estandar(): void
    {
        [$proyecto, $clasificacion] = $this->estructura();

        Sanctum::actingAs($this->admin($proyecto));

        $response = $this->getJson('/api/admin/gastos-comunes/configuracion', $this->cabecera($proyecto));

        $response->assertOk()
            ->assertJsonPath('configuracion.configurada', false)
            ->assertJsonPath('configuracion.dia_generacion', 1)
            ->assertJsonPath('configuracion.resumen_alicuotas.valido', false);

        $tarifas = collect($response->json('configuracion.tarifas'));

        $this->assertNotNull($tarifas->firstWhere('nombre', 'Grande'));
        $this->assertNotNull($tarifas->firstWhere('nombre', 'Estándar'));
        $this->assertSame(1, $tarifas->firstWhere('nombre', 'Grande')['unidades']);
        $this->assertSame(1, $tarifas->firstWhere('nombre', 'Estándar')['unidades']);
    }

    public function test_admin_guarda_configuracion_y_registra_historial(): void
    {
        [$proyecto, $clasificacion] = $this->estructura();
        $admin = $this->admin($proyecto);

        Sanctum::actingAs($admin);

        $this->putJson('/api/admin/gastos-comunes/configuracion', [
            'dia_generacion' => 5,
            'tasa_fondo_reserva' => 0.05,
            'tasa_interes_mora' => 0.015,
            'tarifa_m3_agua_caliente' => 1200,
            'tarifas' => [
                ['clasificacion_id' => null, 'alicuota' => 0.4],
                ['clasificacion_id' => $clasificacion->getKey(), 'alicuota' => 0.6],
            ],
        ], $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('configuracion.dia_generacion', 5)
            ->assertJsonPath('configuracion.resumen_alicuotas.valido', true);

        $this->assertDatabaseHas('gastos_comunes_configuraciones', [
            'proyecto_id' => $proyecto->getKey(),
            'dia_generacion' => 5,
            'updated_by' => $admin->getKey(),
        ]);

        $this->assertDatabaseHas('gastos_comunes_tarifas_clasificacion', [
            'clasificacion_id' => null,
            'alicuota' => 0.4,
        ]);

        $this->assertDatabaseHas('gastos_comunes_tarifas_clasificacion', [
            'clasificacion_id' => $clasificacion->getKey(),
            'alicuota' => 0.6,
        ]);

        $this->assertDatabaseHas('gastos_comunes_historial_cambios', [
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $admin->getKey(),
            'tipo' => 'configuracion',
        ]);
    }

    public function test_guarda_y_lee_periodo_mensual(): void
    {
        [$proyecto] = $this->estructura();
        $this->configurar($proyecto);

        Sanctum::actingAs($this->admin($proyecto));

        $this->getJson('/api/admin/gastos-comunes/periodos/2026-12', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('periodo.existe', false)
            ->assertJsonPath('periodo.estado', 'borrador');

        $this->putJson('/api/admin/gastos-comunes/periodos/2026-12', [
            'total_gastos_ordinarios' => 100000,
            'total_gastos_extraordinarios' => 20000,
        ], $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('periodo.existe', true)
            ->assertJsonPath('periodo.total_gastos_ordinarios', 100000);

        $this->assertDatabaseHas('gastos_comunes_historial_cambios', [
            'proyecto_id' => $proyecto->getKey(),
            'tipo' => 'periodo',
        ]);
    }

    public function test_rechaza_clasificacion_de_otro_proyecto(): void
    {
        [$proyecto] = $this->estructura();
        $otroProyecto = Proyecto::factory()->create();
        $clasificacionAjena = ClasificacionUnidad::query()->create([
            'proyecto_id' => $otroProyecto->getKey(),
            'nombre' => 'Ajena',
        ]);

        Sanctum::actingAs($this->admin($proyecto));

        $this->putJson('/api/admin/gastos-comunes/configuracion', [
            'dia_generacion' => 5,
            'tasa_fondo_reserva' => 0.05,
            'tasa_interes_mora' => 0.015,
            'tarifa_m3_agua_caliente' => 0,
            'tarifas' => [
                ['clasificacion_id' => $clasificacionAjena->getKey(), 'alicuota' => 1],
            ],
        ], $this->cabecera($proyecto))->assertUnprocessable();
    }

    public function test_residente_no_puede_acceder_a_configuracion(): void
    {
        [$proyecto, , $unidad] = $this->estructura();
        $residente = User::factory()->create(['rol' => 'residente']);
        $this->vincular($residente, $unidad);

        Sanctum::actingAs($residente);

        $this->getJson('/api/admin/gastos-comunes/configuracion', $this->cabecera($proyecto))
            ->assertForbidden();
    }

    public function test_modulo_deshabilitado_bloquea_configuracion(): void
    {
        [$proyecto] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['gastos_comunes']]);

        Sanctum::actingAs($this->admin($proyecto));

        $this->getJson('/api/admin/gastos-comunes/configuracion', $this->cabecera($proyecto))
            ->assertForbidden()
            ->assertJsonPath('message', 'El módulo no está habilitado para este proyecto.');
    }

    public function test_superadmin_puede_acceder_a_configuracion(): void
    {
        [$proyecto] = $this->estructura();
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->getJson('/api/admin/gastos-comunes/configuracion', $this->cabecera($proyecto))
            ->assertOk();
    }

    public function test_historial_configuracion_incluye_antes_y_despues(): void
    {
        [$proyecto] = $this->estructura();
        $this->configurar($proyecto);

        $response = $this->getJson(
            '/api/admin/gastos-comunes/historial',
            $this->cabecera($proyecto),
        )->assertOk();

        $detalle = collect($response->json('cambios.0.cambios'));

        $dia = $detalle->firstWhere('campo', 'dia_generacion');
        $this->assertNull($dia['antes']);
        $this->assertSame(5, $dia['despues']);
        $this->assertSame('entero', $dia['formato']);

        $estandar = $detalle->firstWhere('campo', 'alicuota:estandar');
        $this->assertNull($estandar['antes']);
        $this->assertEqualsWithDelta(40.0, $estandar['despues'], 0.000001);
        $this->assertSame('porcentaje', $estandar['formato']);
    }

    public function test_historial_configuracion_registra_solo_campos_modificados(): void
    {
        [$proyecto, $clasificacion] = $this->estructura();
        $this->configurar($proyecto);

        Sanctum::actingAs($this->admin($proyecto));

        $this->putJson('/api/admin/gastos-comunes/configuracion', [
            'dia_generacion' => 10,
            'tasa_fondo_reserva' => 0.06,
            'tasa_interes_mora' => 0.015,
            'tarifa_m3_agua_caliente' => 0,
            'tarifas' => [
                ['clasificacion_id' => null, 'alicuota' => 0.45],
                ['clasificacion_id' => $clasificacion->getKey(), 'alicuota' => 0.55],
            ],
        ], $this->cabecera($proyecto))->assertOk();

        $response = $this->getJson(
            '/api/admin/gastos-comunes/historial',
            $this->cabecera($proyecto),
        )->assertOk();

        $detalle = collect($response->json('cambios.0.cambios'));
        $campos = $detalle->pluck('campo');

        $dia = $detalle->firstWhere('campo', 'dia_generacion');
        $this->assertSame(5, $dia['antes']);
        $this->assertSame(10, $dia['despues']);

        $fondo = $detalle->firstWhere('campo', 'tasa_fondo_reserva');
        $this->assertEqualsWithDelta(5.0, $fondo['antes'], 0.000001);
        $this->assertEqualsWithDelta(6.0, $fondo['despues'], 0.000001);

        $this->assertNotContains('tasa_interes_mora', $campos);
        $this->assertNotContains('tarifa_m3_agua_caliente', $campos);
        $this->assertContains('alicuota:estandar', $campos);
        $this->assertContains('alicuota:'.$clasificacion->getKey(), $campos);
    }

    public function test_historial_no_registra_cuando_no_hay_cambios(): void
    {
        [$proyecto, $clasificacion] = $this->estructura();
        $this->configurar($proyecto);

        $this->putJson('/api/admin/gastos-comunes/configuracion', [
            'dia_generacion' => 5,
            'tasa_fondo_reserva' => 0.05,
            'tasa_interes_mora' => 0.015,
            'tarifa_m3_agua_caliente' => 0,
            'tarifas' => [
                ['clasificacion_id' => null, 'alicuota' => 0.4],
                ['clasificacion_id' => $clasificacion->getKey(), 'alicuota' => 0.6],
            ],
        ], $this->cabecera($proyecto))->assertOk();

        $response = $this->getJson(
            '/api/admin/gastos-comunes/historial',
            $this->cabecera($proyecto),
        )->assertOk();

        $this->assertCount(1, $response->json('cambios'));
    }

    public function test_historial_periodo_incluye_antes_y_despues(): void
    {
        [$proyecto] = $this->estructura();
        $this->configurar($proyecto);

        Sanctum::actingAs($this->admin($proyecto));

        $this->putJson('/api/admin/gastos-comunes/periodos/2026-12', [
            'total_gastos_ordinarios' => 100000,
            'total_gastos_extraordinarios' => 20000,
        ], $this->cabecera($proyecto))->assertOk();

        $this->putJson('/api/admin/gastos-comunes/periodos/2026-12', [
            'total_gastos_ordinarios' => 150000,
            'total_gastos_extraordinarios' => 25000,
        ], $this->cabecera($proyecto))->assertOk();

        $response = $this->getJson(
            '/api/admin/gastos-comunes/historial',
            $this->cabecera($proyecto),
        )->assertOk();

        $detalle = collect($response->json('cambios.0.cambios'));

        $ordinario = $detalle->firstWhere('campo', 'total_gastos_ordinarios');
        $this->assertSame(100000, $ordinario['antes']);
        $this->assertSame(150000, $ordinario['despues']);

        $extraordinario = $detalle->firstWhere('campo', 'total_gastos_extraordinarios');
        $this->assertSame(20000, $extraordinario['antes']);
        $this->assertSame(25000, $extraordinario['despues']);

        $this->putJson('/api/admin/gastos-comunes/periodos/2026-12', [
            'total_gastos_ordinarios' => 150000,
            'total_gastos_extraordinarios' => 25000,
        ], $this->cabecera($proyecto))->assertOk();

        $sinCambios = $this->getJson(
            '/api/admin/gastos-comunes/historial',
            $this->cabecera($proyecto),
        )->assertOk();

        $this->assertCount(3, $sinCambios->json('cambios'));
    }

    /**
     * @return array{0: Proyecto, 1: ClasificacionUnidad, 2: UnidadPrincipal}
     */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create(['modulos' => []]);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $estandar = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => 'Torre A-101']);
        $clasificacion = ClasificacionUnidad::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'nombre' => 'Grande',
        ]);
        UnidadPrincipal::factory()->for($agrupacion)->create([
            'identificador' => 'Torre A-102',
            'clasificacion_id' => $clasificacion->getKey(),
        ]);

        return [$proyecto, $clasificacion, $estandar];
    }

    private function admin(Proyecto $proyecto): User
    {
        $admin = User::factory()->administrador()->create([
            'proyecto_id' => $proyecto->getKey(),
        ]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return $admin;
    }

    private function vincular(User $usuario, UnidadPrincipal $unidad): void
    {
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $usuario->getKey(),
            'tipo_vinculo' => 'residente',
            'fecha_inicio' => now()->toDateString(),
            'es_actual' => true,
        ]);
    }

    private function configurar(Proyecto $proyecto): void
    {
        $clasificacion = $proyecto->clasificaciones()->firstOrFail();

        Sanctum::actingAs($this->admin($proyecto));

        $this->putJson('/api/admin/gastos-comunes/configuracion', [
            'dia_generacion' => 5,
            'tasa_fondo_reserva' => 0.05,
            'tasa_interes_mora' => 0.015,
            'tarifa_m3_agua_caliente' => 0,
            'tarifas' => [
                ['clasificacion_id' => null, 'alicuota' => 0.4],
                ['clasificacion_id' => $clasificacion->getKey(), 'alicuota' => 0.6],
            ],
        ], $this->cabecera($proyecto))->assertOk();
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
