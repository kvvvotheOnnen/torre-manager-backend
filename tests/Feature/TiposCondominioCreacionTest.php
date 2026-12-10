<?php

namespace Tests\Feature;

use App\Models\Proyecto;
use App\Models\User;
use Features\Superadmin\Domain\Entities\TipoCondominio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TiposCondominioCreacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_solo_torres_y_edificio_son_creables(): void
    {
        $this->assertSame(
            [TipoCondominio::Torres, TipoCondominio::Edificio],
            TipoCondominio::creables(),
        );

        $this->assertTrue(TipoCondominio::Torres->puedeCrearse());
        $this->assertTrue(TipoCondominio::Edificio->puedeCrearse());
        $this->assertFalse(TipoCondominio::Casas->puedeCrearse());
        $this->assertFalse(TipoCondominio::Mixto->puedeCrearse());
    }

    public function test_rechaza_crear_proyecto_con_casas_o_mixto(): void
    {
        $admin = User::factory()->administrador()->create();
        Sanctum::actingAs(User::factory()->superadmin()->create());

        foreach (['casas', 'mixto'] as $tipo) {
            $this->postJson('/api/superadmin/proyectos', [
                'nombre' => 'Proyecto '.$tipo,
                'tipo_condominio' => $tipo,
                'modulos' => ['infraestructura'],
                'agrupaciones' => [
                    [
                        'nombre' => 'Torre A',
                        'tipo' => 'torre',
                        'piso_desde' => 1,
                        'piso_hasta' => 1,
                        'unidades_por_piso' => 1,
                    ],
                ],
                'instalaciones' => [],
                'admin_ids' => [$admin->getKey()],
                'estacionamientos' => 0,
                'bodegas' => 0,
            ])->assertStatus(422);
        }

        $this->assertSame(0, Proyecto::query()->count());
    }

    public function test_rechaza_cambiar_borrador_a_casas_o_mixto(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $id = $this->postJson('/api/superadmin/proyectos/borrador', [
            'nombre' => 'Borrador tipos',
        ])->assertCreated()->json('id');

        foreach (['casas', 'mixto'] as $tipo) {
            $this->patchJson("/api/superadmin/proyectos/{$id}/borrador", [
                'tipo_condominio' => $tipo,
            ])->assertStatus(422);
        }

        $this->assertDatabaseHas('proyectos', [
            'id' => $id,
            'tipo_condominio' => 'torres',
        ]);
    }
}
