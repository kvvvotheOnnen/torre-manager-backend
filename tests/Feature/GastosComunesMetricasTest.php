<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GastosComunesMetricasTest extends TestCase
{
    use RefreshDatabase;

    public function test_metricas_sin_periodos_devuelve_ceros_y_unidades_actuales(): void
    {
        [$proyecto] = $this->estructura();

        Sanctum::actingAs($this->admin($proyecto));

        $this->getJson('/api/admin/gastos-comunes/metricas', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('periodos', [])
            ->assertJsonPath('metricas.total_unidades', 2)
            ->assertJsonPath('metricas.unidades_pagadas', 0)
            ->assertJsonPath('metricas.monto_recaudado', 0)
            ->assertJsonPath('metricas.monto_emitido', 0)
            ->assertJsonPath('metricas.monto_gastos_ordinarios', 0);
    }

    public function test_metricas_reflejan_boletas_pagadas_y_recaudacion(): void
    {
        [$proyecto, $unidades] = $this->estructura();
        $this->configurar($proyecto);
        $this->generarPeriodo($proyecto, '2026-12', 100000);

        $boleta = BoletaGastoComun::query()
            ->whereIn('unidad_principal_id', $unidades->pluck('id')->all())
            ->firstOrFail();
        $boleta->update(['estado' => 'pagada']);

        Sanctum::actingAs($this->admin($proyecto));

        $response = $this->getJson(
            '/api/admin/gastos-comunes/metricas',
            $this->cabecera($proyecto),
        )->assertOk();

        $response
            ->assertJsonPath('periodo_seleccionado', '2026-12')
            ->assertJsonPath('metricas.total_unidades', 2)
            ->assertJsonPath('metricas.unidades_pagadas', 1)
            ->assertJsonPath('metricas.monto_recaudado', 52500)
            ->assertJsonPath('metricas.monto_emitido', 105000)
            ->assertJsonPath('metricas.monto_gastos_ordinarios', 100000)
            ->assertJsonPath('recaudacion.0.periodo', '2026-12')
            ->assertJsonPath('recaudacion.0.monto_recaudado', 52500);
    }

    public function test_metricas_permite_seleccionar_y_listar_periodos(): void
    {
        [$proyecto] = $this->estructura();
        $this->configurar($proyecto);
        $this->generarPeriodo($proyecto, '2026-12', 100000);
        $this->generarPeriodo($proyecto, '2027-01', 200000);

        Sanctum::actingAs($this->admin($proyecto));

        $this->getJson(
            '/api/admin/gastos-comunes/metricas?periodo=2026-12',
            $this->cabecera($proyecto),
        )->assertOk()
            ->assertJsonPath('periodo_seleccionado', '2026-12')
            ->assertJsonPath('metricas.monto_emitido', 105000)
            ->assertJsonPath('metricas.monto_gastos_ordinarios', 100000)
            ->assertJsonCount(2, 'periodos')
            ->assertJsonCount(2, 'recaudacion');
    }

    public function test_metricas_gastos_ordinarios_siguen_al_periodo_seleccionado(): void
    {
        [$proyecto] = $this->estructura();
        $this->configurar($proyecto);
        $this->generarPeriodo($proyecto, '2026-12', 100000);
        $this->generarPeriodo($proyecto, '2027-01', 200000);

        Sanctum::actingAs($this->admin($proyecto));

        $this->getJson(
            '/api/admin/gastos-comunes/metricas?periodo=2027-01',
            $this->cabecera($proyecto),
        )->assertOk()
            ->assertJsonPath('periodo_seleccionado', '2027-01')
            ->assertJsonPath('metricas.monto_gastos_ordinarios', 200000);
    }

    public function test_modulo_deshabilitado_bloquea_metricas(): void
    {
        [$proyecto] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['gastos_comunes']]);

        Sanctum::actingAs($this->admin($proyecto));

        $this->getJson('/api/admin/gastos-comunes/metricas', $this->cabecera($proyecto))
            ->assertForbidden();
    }

    public function test_residente_no_puede_ver_metricas(): void
    {
        [$proyecto, $unidades] = $this->estructura();
        $residente = User::factory()->create(['rol' => 'residente']);
        $residente->proyectos()->attach($proyecto, ['rol' => 'residente', 'estado' => 'activo']);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidades->first()->getKey(),
            'usuario_id' => $residente->getKey(),
            'tipo_vinculo' => 'residente',
            'fecha_inicio' => now()->toDateString(),
            'es_actual' => true,
        ]);

        Sanctum::actingAs($residente);

        $this->getJson('/api/admin/gastos-comunes/metricas', $this->cabecera($proyecto))
            ->assertForbidden();
    }

    /**
     * @return array{0: Proyecto, 1: Collection<int, UnidadPrincipal>}
     */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create(['modulos' => []]);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidades = collect([
            UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => 'Torre A-101']),
            UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => 'Torre A-102']),
        ]);

        return [$proyecto, $unidades];
    }

    private function admin(Proyecto $proyecto): User
    {
        $admin = User::factory()->administrador()->create([
            'proyecto_id' => $proyecto->getKey(),
        ]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return $admin;
    }

    private function configurar(Proyecto $proyecto): void
    {
        Sanctum::actingAs($this->admin($proyecto));

        $this->putJson('/api/admin/gastos-comunes/configuracion', [
            'dia_generacion' => 5,
            'tasa_fondo_reserva' => 0.05,
            'tasa_interes_mora' => 0,
            'tarifa_m3_agua_caliente' => 0,
            'tarifas' => [
                ['clasificacion_id' => null, 'alicuota' => 0.5],
            ],
        ], $this->cabecera($proyecto))->assertOk();
    }

    private function generarPeriodo(Proyecto $proyecto, string $periodo, int $totalOrdinario): void
    {
        Sanctum::actingAs($this->admin($proyecto));

        $this->putJson(
            "/api/admin/gastos-comunes/periodos/{$periodo}",
            [
                'total_gastos_ordinarios' => $totalOrdinario,
                'total_gastos_extraordinarios' => 0,
            ],
            $this->cabecera($proyecto),
        )->assertOk();

        $this->postJson(
            "/api/admin/gastos-comunes/periodos/{$periodo}/generar",
            [],
            $this->cabecera($proyecto),
        )->assertOk();
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
