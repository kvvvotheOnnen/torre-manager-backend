<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\Paquete;
use App\Models\PeriodoGastoComun;
use App\Models\Proyecto;
use App\Models\PublicacionMarketplace;
use App\Models\RegistroAcceso;
use App\Models\Reserva;
use App\Models\SolicitudResidente;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use App\Models\Visita;
use App\Models\Votacion;
use App\Models\VotacionOpcion;
use App\Models\VotacionVoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardMetricasTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_recibe_todas_las_metricas_operativas(): void
    {
        [$proyecto, $unidades] = $this->estructura();
        $admin = $this->usuarioEn($proyecto, 'administrador');

        $this->crearGastos($proyecto, $unidades);
        $this->crearVotaciones($proyecto, $admin);
        Reserva::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'estado' => 'pendiente',
        ]);
        Paquete::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'estado' => 'pendiente',
        ]);
        PublicacionMarketplace::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'estado' => 'pendiente',
        ]);
        PublicacionMarketplace::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'estado' => 'disponible',
        ]);
        $this->crearMetricasConserje($proyecto, $unidades);

        Sanctum::actingAs($admin);

        $this->getJson('/api/dashboard/metricas', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('gastos_comunes.total_unidades', 2)
            ->assertJsonPath('gastos_comunes.unidades_pagadas', 1)
            ->assertJsonPath('gastos_comunes.monto_recaudado', 1000)
            ->assertJsonPath('gastos_comunes.monto_emitido', 2000)
            ->assertJsonPath('gastos_comunes.monto_gastos_ordinarios', 1000)
            ->assertJsonCount(1, 'gastos_comunes.recaudacion')
            ->assertJsonPath('gastos_comunes.recaudacion.0.periodo', '2026-12')
            ->assertJsonPath('gastos_comunes.recaudacion.0.monto_recaudado', 1000)
            ->assertJsonPath('votaciones.activas', 1)
            ->assertJsonPath('votaciones.programadas', 1)
            ->assertJsonPath('votaciones.cerradas', 1)
            ->assertJsonPath('votaciones.total_votos', 1)
            ->assertJsonPath('unidades.total', 2)
            ->assertJsonPath('unidades.con_residentes', 1)
            ->assertJsonPath('unidades.sin_residentes', 1)
            ->assertJsonPath('reservas_pendientes', 1)
            ->assertJsonPath('paquetes_pendientes', 1)
            ->assertJsonPath('publicaciones_pendientes', 1)
            ->assertJsonPath('publicaciones_disponibles', 1)
            ->assertJsonPath('solicitudes_residentes_pendientes', 1)
            ->assertJsonPath('control_acceso.visitas_esperadas_hoy', 1)
            ->assertJsonPath('control_acceso.accesos_abiertos', 1);
    }

    public function test_conserje_solo_recibe_metricas_de_sus_modulos(): void
    {
        [$proyecto, $unidades] = $this->estructura();
        $conserje = $this->usuarioEn($proyecto, 'conserje');

        $this->crearGastos($proyecto, $unidades);
        $this->crearVotaciones($proyecto, $conserje);
        $this->crearMetricasConserje($proyecto, $unidades);
        PublicacionMarketplace::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'estado' => 'pendiente',
        ]);
        PublicacionMarketplace::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'estado' => 'disponible',
        ]);

        Sanctum::actingAs($conserje);

        $this->getJson('/api/dashboard/metricas', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('gastos_comunes', null)
            ->assertJsonPath('votaciones', null)
            ->assertJsonPath('unidades.total', 2)
            ->assertJsonPath('unidades.con_residentes', 1)
            ->assertJsonPath('reservas_pendientes', 0)
            ->assertJsonPath('paquetes_pendientes', 0)
            ->assertJsonPath('publicaciones_pendientes', 1)
            ->assertJsonPath('publicaciones_disponibles', 1)
            ->assertJsonPath('solicitudes_residentes_pendientes', 1)
            ->assertJsonPath('control_acceso.visitas_esperadas_hoy', 1)
            ->assertJsonPath('control_acceso.accesos_abiertos', 1);
    }

    public function test_modulo_deshabilitado_oculta_su_metrica(): void
    {
        [$proyecto, $unidades] = $this->estructura();
        $admin = $this->usuarioEn($proyecto, 'administrador');

        $this->crearGastos($proyecto, $unidades);
        $this->crearVotaciones($proyecto, $admin);
        $proyecto->update([
            'modulos_deshabilitados' => [
                'gastos_comunes',
                'votaciones',
                'paqueteria',
                'marketplace',
                'instalaciones_extra',
                'solicitudes_residente',
                'control_acceso',
            ],
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/dashboard/metricas', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('gastos_comunes', null)
            ->assertJsonPath('votaciones', null)
            ->assertJsonPath('reservas_pendientes', null)
            ->assertJsonPath('paquetes_pendientes', null)
            ->assertJsonPath('publicaciones_pendientes', null)
            ->assertJsonPath('publicaciones_disponibles', null)
            ->assertJsonPath('solicitudes_residentes_pendientes', null)
            ->assertJsonPath('control_acceso', null)
            ->assertJsonPath('unidades.total', 2);
    }

    public function test_no_permite_metricas_de_un_proyecto_ajeno(): void
    {
        [$proyectoPropio] = $this->estructura();
        [$proyectoAjeno] = $this->estructura('Proyecto ajeno');
        $admin = $this->usuarioEn($proyectoPropio, 'administrador');

        Sanctum::actingAs($admin);

        $this->getJson('/api/dashboard/metricas', $this->cabecera($proyectoAjeno))
            ->assertNotFound();
    }

    public function test_superadmin_queda_fuera_de_las_metricas_operativas(): void
    {
        [$proyecto] = $this->estructura();
        $superadmin = User::factory()->superadmin()->create();

        Sanctum::actingAs($superadmin);

        $this->getJson('/api/dashboard/metricas', $this->cabecera($proyecto))
            ->assertForbidden();
    }

    /**
     * @return array{0: Proyecto, 1: array{0: UnidadPrincipal, 1: UnidadPrincipal}}
     */
    private function estructura(string $nombre = 'Proyecto'): array
    {
        $proyecto = Proyecto::factory()->create(['nombre' => $nombre]);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidadConResidente = UnidadPrincipal::factory()->for($agrupacion)->create([
            'identificador' => 'Torre A-101',
        ]);
        $unidadSinResidente = UnidadPrincipal::factory()->for($agrupacion)->create([
            'identificador' => 'Torre A-102',
        ]);

        $residente = User::factory()->create();

        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidadConResidente->getKey(),
            'usuario_id' => $residente->getKey(),
            'tipo_vinculo' => 'propietario',
            'fecha_inicio' => now()->toDateString(),
            'es_actual' => true,
        ]);

        return [$proyecto, [$unidadConResidente, $unidadSinResidente]];
    }

    private function usuarioEn(Proyecto $proyecto, string $rol): User
    {
        $usuario = User::factory()->create(['rol' => $rol]);
        $usuario->proyectos()->attach($proyecto, [
            'rol' => $rol,
            'estado' => 'activo',
        ]);

        return $usuario;
    }

    /**
     * @param  array{0: UnidadPrincipal, 1: UnidadPrincipal}  $unidades
     */
    private function crearGastos(Proyecto $proyecto, array $unidades): void
    {
        $periodo = PeriodoGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'periodo' => '2026-12',
            'total_gastos_ordinarios' => 1000,
            'total_gastos_extraordinarios' => 0,
            'estado' => 'generado',
            'generado_at' => now(),
        ]);

        BoletaGastoComun::query()->create([
            'periodo_id' => $periodo->getKey(),
            'unidad_principal_id' => $unidades[0]->getKey(),
            'total_mes' => 1000,
            'total_a_pagar' => 1000,
            'estado' => 'pagada',
        ]);

        BoletaGastoComun::query()->create([
            'periodo_id' => $periodo->getKey(),
            'unidad_principal_id' => $unidades[1]->getKey(),
            'total_mes' => 1000,
            'total_a_pagar' => 1000,
            'estado' => 'pendiente',
        ]);
    }

    private function crearVotaciones(Proyecto $proyecto, User $usuario): void
    {
        $hoy = now()->timezone('America/Santiago');

        $activa = Votacion::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'titulo' => 'Votación activa',
            'descripcion' => 'Vigente',
            'fecha_inicio' => $hoy->toDateString(),
            'fecha_fin' => $hoy->copy()->addDays(5)->toDateString(),
            'created_by' => $usuario->getKey(),
        ]);

        $opcion = VotacionOpcion::query()->create([
            'votacion_id' => $activa->getKey(),
            'etiqueta' => 'Apruebo',
            'orden' => 1,
        ]);

        VotacionVoto::query()->create([
            'votacion_id' => $activa->getKey(),
            'opcion_id' => $opcion->getKey(),
            'usuario_id' => $usuario->getKey(),
        ]);

        Votacion::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'titulo' => 'Votación programada',
            'descripcion' => 'Futura',
            'fecha_inicio' => $hoy->copy()->addDays(10)->toDateString(),
            'fecha_fin' => $hoy->copy()->addDays(15)->toDateString(),
            'created_by' => $usuario->getKey(),
        ]);

        Votacion::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'titulo' => 'Votación cerrada',
            'descripcion' => 'Pasada',
            'fecha_inicio' => $hoy->copy()->subDays(10)->toDateString(),
            'fecha_fin' => $hoy->copy()->subDays(5)->toDateString(),
            'created_by' => $usuario->getKey(),
        ]);
    }

    /**
     * @param  array{0: UnidadPrincipal, 1: UnidadPrincipal}  $unidades
     */
    private function crearMetricasConserje(Proyecto $proyecto, array $unidades): void
    {
        SolicitudResidente::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidades[0]->getKey(),
            'tipo_solicitud' => 'propietario',
            'origen' => 'seeder',
            'estado' => 'pendiente',
        ]);

        Visita::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidades[0]->getKey(),
            'fecha' => now()->timezone('America/Santiago')->toDateString(),
            'estado' => 'autorizada',
        ]);

        RegistroAcceso::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidades[0]->getKey(),
            'tipo_movimiento' => 'entrada',
            'registro_entrada_id' => null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
