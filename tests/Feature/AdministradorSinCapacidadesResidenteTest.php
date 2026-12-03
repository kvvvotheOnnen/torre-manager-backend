<?php

namespace Tests\Feature;

use App\Models\Proyecto;
use App\Models\User;
use Features\Dashboard\Domain\Contracts\AutorizadorCapacidades;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AdministradorSinCapacidadesResidenteTest extends TestCase
{
    use RefreshDatabase;

    private Proyecto $proyecto;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->proyecto = Proyecto::factory()->create([
            'modulos' => ['instalaciones_extra', 'control_acceso', 'gastos_comunes'],
            'modulos_deshabilitados' => [],
        ]);

        $this->admin = User::factory()->administrador()->create();
        $this->admin->proyectos()->attach($this->proyecto, [
            'rol' => 'administrador',
            'estado' => 'activo',
        ]);

        Sanctum::actingAs($this->admin);
    }

    public function test_el_administrador_no_tiene_capacidades_exclusivas_de_residente(): void
    {
        $autorizador = $this->app->make(AutorizadorCapacidades::class);
        $usuarioId = (string) $this->admin->getKey();
        $proyectoId = (string) $this->proyecto->getKey();

        foreach (['reservas.solicitar', 'control_acceso.mis_visitas', 'gastos.ver_propio'] as $capacidad) {
            $this->assertFalse(
                $autorizador->puede($usuarioId, $proyectoId, $capacidad),
                "El administrador no debería tener la capacidad {$capacidad}.",
            );
        }

        foreach (['reservas.gestionar', 'control_acceso.bitacora', 'gastos.configurar'] as $capacidad) {
            $this->assertTrue(
                $autorizador->puede($usuarioId, $proyectoId, $capacidad),
                "El administrador debería conservar la capacidad {$capacidad}.",
            );
        }
    }

    public function test_las_funciones_del_administrador_no_incluyen_las_de_residente(): void
    {
        $respuesta = $this->getJson('/api/dashboard/funciones', $this->cabecera())->assertOk();
        $ids = array_column($respuesta->json('funciones'), 'id');

        $this->assertNotContains('reservas_solicitar', $ids);
        $this->assertNotContains('control_acceso_propio', $ids);
        $this->assertNotContains('gastos_comunes', $ids);

        $this->assertContains('reservas_gestionar', $ids);
        $this->assertContains('control_acceso_bitacora', $ids);
    }

    public function test_los_endpoints_de_residente_quedan_denegados_para_el_administrador(): void
    {
        $this->postJson('/api/reservas', [], $this->cabecera())->assertForbidden();
        $this->postJson('/api/control-acceso/mis-visitas', [], $this->cabecera())->assertForbidden();
        $this->getJson('/api/residente/gastos-comunes/estado-cuenta', $this->cabecera())->assertForbidden();
    }

    public function test_el_administrador_conserva_sus_endpoints_de_gestion(): void
    {
        $this->getJson('/api/reservas/espacios', $this->cabecera())->assertOk();
        $this->getJson('/api/reservas', $this->cabecera())->assertOk();
        $this->getJson('/api/control-acceso/bitacora', $this->cabecera())->assertOk();
        $this->getJson('/api/admin/gastos-comunes/configuracion', $this->cabecera())->assertOk();
    }

    /** @return array<string, string> */
    private function cabecera(): array
    {
        return ['X-Proyecto-Id' => (string) $this->proyecto->getKey()];
    }
}
