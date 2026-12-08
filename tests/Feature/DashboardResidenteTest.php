<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\Comunicado;
use App\Models\PeriodoGastoComun;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use App\Models\Votacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardResidenteTest extends TestCase
{
    use RefreshDatabase;

    public function test_residente_recibe_deuda_proximo_gasto_noticias_y_votaciones(): void
    {
        [$proyecto, $unidad, $residente] = $this->estructura();

        $this->crearGastoPendiente($proyecto, $unidad);
        $this->crearNoticias($proyecto, $residente);
        $this->crearVotaciones($proyecto, $residente);

        Sanctum::actingAs($residente);

        $this->getJson('/api/dashboard/residente', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('deudas_pendientes.total_pendiente', 45000)
            ->assertJsonPath('deudas_pendientes.tiene_deuda', true)
            ->assertJsonPath('proximo_gasto_comun.periodo', '2026-12')
            ->assertJsonPath('proximo_gasto_comun.fecha_generacion', '2026-12-05')
            ->assertJsonPath('proximo_gasto_comun.monto', 45000)
            ->assertJsonCount(5, 'noticias')
            ->assertJsonPath('noticias.0.titulo', 'Noticia 5')
            ->assertJsonCount(3, 'votaciones')
            ->assertJsonPath('votaciones.0.estado_visual', 'por_caducar')
            ->assertJsonPath('votaciones.1.estado_visual', 'vigente')
            ->assertJsonPath('votaciones.2.estado_visual', 'finalizada');
    }

    public function test_modulo_deshabilitado_oculta_su_resumen(): void
    {
        [$proyecto, $unidad, $residente] = $this->estructura();

        $this->crearGastoPendiente($proyecto, $unidad);
        $this->crearNoticias($proyecto, $residente);
        $this->crearVotaciones($proyecto, $residente);

        $proyecto->update([
            'modulos_deshabilitados' => [
                'gastos_comunes',
                'alertas_noticias',
                'votaciones',
            ],
        ]);

        Sanctum::actingAs($residente);

        $this->getJson('/api/dashboard/residente', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('deudas_pendientes', null)
            ->assertJsonPath('proximo_gasto_comun', null)
            ->assertJsonPath('noticias', [])
            ->assertJsonPath('votaciones', []);
    }

    public function test_no_permite_resumen_de_un_proyecto_ajeno(): void
    {
        [$proyectoPropio] = $this->estructura();
        [$proyectoAjeno] = $this->estructura('Proyecto ajeno');
        $residente = $this->residenteEn($proyectoPropio);

        Sanctum::actingAs($residente);

        $this->getJson('/api/dashboard/residente', $this->cabecera($proyectoAjeno))
            ->assertNotFound();
    }

    public function test_superadmin_queda_fuera_del_resumen_residente(): void
    {
        [$proyecto] = $this->estructura();
        $superadmin = User::factory()->superadmin()->create();

        Sanctum::actingAs($superadmin);

        $this->getJson('/api/dashboard/residente', $this->cabecera($proyecto))
            ->assertForbidden();
    }

    /**
     * @return array{0: Proyecto, 1: UnidadPrincipal, 2: User}
     */
    private function estructura(string $nombre = 'Proyecto'): array
    {
        $proyecto = Proyecto::factory()->create(['nombre' => $nombre]);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidad = UnidadPrincipal::factory()->for($agrupacion)->create([
            'identificador' => 'Torre A-101',
        ]);
        $residente = $this->residenteEn($proyecto);

        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $residente->getKey(),
            'tipo_vinculo' => 'residente',
            'fecha_inicio' => now()->toDateString(),
            'es_actual' => true,
        ]);

        return [$proyecto, $unidad, $residente];
    }

    private function residenteEn(Proyecto $proyecto): User
    {
        $residente = User::factory()->create(['rol' => 'residente']);
        $residente->proyectos()->attach($proyecto, [
            'rol' => 'residente',
            'estado' => 'activo',
        ]);

        return $residente;
    }

    private function crearGastoPendiente(Proyecto $proyecto, UnidadPrincipal $unidad): void
    {
        $periodo = PeriodoGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'periodo' => '2026-12',
            'total_gastos_ordinarios' => 45000,
            'total_gastos_extraordinarios' => 0,
            'estado' => 'generado',
            'generado_at' => '2026-12-05 10:00:00',
        ]);

        BoletaGastoComun::query()->create([
            'periodo_id' => $periodo->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'total_mes' => 45000,
            'total_a_pagar' => 45000,
            'estado' => 'pendiente',
        ]);
    }

    private function crearNoticias(Proyecto $proyecto, User $autor): void
    {
        for ($i = 0; $i < 6; $i++) {
            Comunicado::query()->create([
                'proyecto_id' => $proyecto->getKey(),
                'tipo' => 'noticia',
                'titulo' => 'Noticia '.$i,
                'mensaje' => 'Contenido de la noticia '.$i,
                'categoria' => 'comunidad',
                'destinatarios' => 'toda_la_comunidad',
                'estado' => 'publicada',
                'requiere_confirmacion' => false,
                'autor_id' => $autor->getKey(),
            ]);
        }
    }

    private function crearVotaciones(Proyecto $proyecto, User $creador): void
    {
        $hoy = now()->timezone('America/Santiago');

        $this->crearVotacion($proyecto, $creador, $hoy->copy()->subDay(), $hoy->copy()->addDays(2), 'Por caducar');
        $this->crearVotacion($proyecto, $creador, $hoy->copy()->subDay(), $hoy->copy()->addDays(5), 'Vigente');
        $this->crearVotacion($proyecto, $creador, $hoy->copy()->subDays(5), $hoy->copy()->subDays(2), 'Cerrada reciente');
        $this->crearVotacion($proyecto, $creador, $hoy->copy()->subDays(20), $hoy->copy()->subDays(10), 'Cerrada antigua');
    }

    private function crearVotacion(
        Proyecto $proyecto,
        User $creador,
        \DateTimeInterface $inicio,
        \DateTimeInterface $fin,
        string $titulo,
    ): void {
        Votacion::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'titulo' => $titulo,
            'descripcion' => 'Votación de prueba',
            'fecha_inicio' => $inicio->format('Y-m-d'),
            'fecha_fin' => $fin->format('Y-m-d'),
            'created_by' => $creador->getKey(),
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
