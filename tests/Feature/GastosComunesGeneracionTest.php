<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\ClasificacionUnidad;
use App\Models\Notificacion;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GastosComunesGeneracionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_genera_boletas_por_clasificacion_y_notifica_residentes(): void
    {
        [$proyecto, $clasificacion, $unidadEstandar, $unidadGrande, $residenteEstandar, $residenteGrande] = $this->estructura();

        $admin = $this->admin($proyecto);
        $this->configurar($proyecto, $clasificacion);
        $this->guardarPeriodo($proyecto);

        Sanctum::actingAs($admin);

        $response = $this->postJson(
            '/api/admin/gastos-comunes/periodos/2026-12/generar',
            [],
            $this->cabecera($proyecto),
        );

        $response->assertOk()
            ->assertJsonPath('boletas_generadas', 2)
            ->assertJsonPath('periodo.estado', 'generado');

        $this->assertDatabaseHas('gastos_comunes_boletas', [
            'unidad_principal_id' => $unidadEstandar->getKey(),
            'cobro_ordinario' => 40000,
            'cobro_extraordinario' => 8000,
            'cobro_fondo_reserva' => 2000,
            'total_a_pagar' => 50000,
        ]);

        $this->assertDatabaseHas('gastos_comunes_boletas', [
            'unidad_principal_id' => $unidadGrande->getKey(),
            'cobro_ordinario' => 60000,
            'cobro_extraordinario' => 12000,
            'cobro_fondo_reserva' => 3000,
            'total_a_pagar' => 75000,
        ]);

        foreach ([$residenteEstandar, $residenteGrande] as $residente) {
            $this->assertDatabaseHas('notificaciones', [
                'usuario_id' => $residente->getKey(),
                'tipo' => 'gasto_comun',
                'titulo' => 'Gasto común disponible',
            ]);
        }

        $totalNotificaciones = Notificacion::query()->count();

        $this->postJson(
            '/api/admin/gastos-comunes/periodos/2026-12/generar',
            [],
            $this->cabecera($proyecto),
        )->assertOk();

        $this->assertSame(2, BoletaGastoComun::query()->count());
        $this->assertSame($totalNotificaciones, Notificacion::query()->count());
    }

    public function test_residente_ve_solo_las_boletas_de_su_unidad(): void
    {
        [$proyecto, $clasificacion, , , $residenteEstandar] = $this->estructura();

        $this->configurar($proyecto, $clasificacion);
        $this->guardarPeriodo($proyecto);

        Sanctum::actingAs($this->admin($proyecto));
        $this->postJson(
            '/api/admin/gastos-comunes/periodos/2026-12/generar',
            [],
            $this->cabecera($proyecto),
        )->assertOk();

        Sanctum::actingAs($residenteEstandar);

        $this->getJson('/api/residente/gastos-comunes/boletas', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(1, 'boletas')
            ->assertJsonPath('boletas.0.periodo', '2026-12')
            ->assertJsonPath('boletas.0.total_a_pagar', 50000);
    }

    public function test_el_comando_genera_en_el_dia_configurado(): void
    {
        [$proyecto, $clasificacion] = $this->estructura();

        $this->configurar($proyecto, $clasificacion);
        $this->guardarPeriodo($proyecto);

        Carbon::setTestNow(Carbon::parse('2026-12-05 09:00:00', 'America/Santiago'));

        $this->artisan('gastos:generar-boletas')->assertSuccessful();

        $this->assertDatabaseHas('gastos_comunes_periodos', [
            'proyecto_id' => $proyecto->getKey(),
            'periodo' => '2026-12',
            'estado' => 'generado',
        ]);
        $this->assertSame(2, BoletaGastoComun::query()->count());
    }

    /**
     * @return array{0: Proyecto, 1: ClasificacionUnidad, 2: UnidadPrincipal, 3: UnidadPrincipal, 4: User, 5: User}
     */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create(['modulos' => []]);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidadEstandar = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => 'Torre A-101']);
        $clasificacion = ClasificacionUnidad::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'nombre' => 'Grande',
        ]);
        $unidadGrande = UnidadPrincipal::factory()->for($agrupacion)->create([
            'identificador' => 'Torre A-102',
            'clasificacion_id' => $clasificacion->getKey(),
        ]);

        $residenteEstandar = $this->residente($unidadEstandar);
        $residenteGrande = $this->residente($unidadGrande);

        return [$proyecto, $clasificacion, $unidadEstandar, $unidadGrande, $residenteEstandar, $residenteGrande];
    }

    private function admin(Proyecto $proyecto): User
    {
        $admin = User::factory()->administrador()->create([
            'proyecto_id' => $proyecto->getKey(),
        ]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return $admin;
    }

    private function residente(UnidadPrincipal $unidad): User
    {
        $residente = User::factory()->create(['rol' => 'residente']);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $residente->getKey(),
            'tipo_vinculo' => 'residente',
            'fecha_inicio' => now()->toDateString(),
            'es_actual' => true,
        ]);

        $residente->proyectos()->attach($unidad->agrupacion->proyecto_id, [
            'rol' => 'residente',
            'estado' => 'activo',
        ]);

        return $residente;
    }

    private function configurar(Proyecto $proyecto, ClasificacionUnidad $clasificacion): void
    {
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

    private function guardarPeriodo(Proyecto $proyecto): void
    {
        Sanctum::actingAs($this->admin($proyecto));

        $this->putJson('/api/admin/gastos-comunes/periodos/2026-12', [
            'total_gastos_ordinarios' => 100000,
            'total_gastos_extraordinarios' => 20000,
        ], $this->cabecera($proyecto))->assertOk();
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
