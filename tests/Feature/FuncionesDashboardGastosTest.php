<?php

namespace Tests\Feature;

use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FuncionesDashboardGastosTest extends TestCase
{
    use RefreshDatabase;

    public function test_residente_y_propietario_ven_el_historial_de_pagos(): void
    {
        $proyecto = Proyecto::factory()->create(['modulos' => []]);

        foreach (['residente', 'propietario'] as $rol) {
            $usuario = $this->usuarioEn($proyecto, $rol);

            $ids = $this->idsPara($usuario, $proyecto);

            $this->assertContains('gastos_comunes', $ids);
            $this->assertContains('gastos_comunes_historial', $ids);
        }
    }

    public function test_administrador_no_ve_el_historial_de_pagos_propio(): void
    {
        $proyecto = Proyecto::factory()->create(['modulos' => []]);
        $admin = $this->usuarioEn($proyecto, 'administrador');

        $ids = $this->idsPara($admin, $proyecto);

        $this->assertNotContains('gastos_comunes', $ids);
        $this->assertNotContains('gastos_comunes_historial', $ids);
    }

    private function usuarioEn(Proyecto $proyecto, string $rol): User
    {
        $usuario = User::factory()->create(['rol' => $rol]);
        $usuario->proyectos()->attach($proyecto, ['rol' => $rol, 'estado' => 'activo']);

        return $usuario;
    }

    /** @return string[] */
    private function idsPara(User $usuario, Proyecto $proyecto): array
    {
        Sanctum::actingAs($usuario);

        $respuesta = $this->getJson('/api/dashboard/funciones', [
            'X-Proyecto-Id' => (string) $proyecto->getKey(),
        ])->assertOk();

        return array_column($respuesta->json('funciones'), 'id');
    }
}
