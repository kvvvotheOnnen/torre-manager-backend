<?php

namespace Tests\Feature;

use App\Models\Proyecto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ModuloPersonasExternasOficiosRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_migracion_limpia_el_modulo_de_los_proyectos(): void
    {
        $proyecto = Proyecto::factory()->create([
            'modulos' => ['infraestructura', 'personas_externas_oficios'],
            'modulos_deshabilitados' => ['personas_externas_oficios', 'paqueteria'],
        ]);

        $this->migracion()->up();

        $actualizado = $proyecto->fresh();

        $this->assertSame(['infraestructura'], $actualizado->modulos);
        $this->assertSame(['paqueteria'], $actualizado->modulos_deshabilitados);
    }

    public function test_la_migracion_es_idempotente(): void
    {
        $proyecto = Proyecto::factory()->create([
            'modulos' => ['infraestructura'],
            'modulos_deshabilitados' => ['paqueteria'],
        ]);

        $migracion = $this->migracion();
        $migracion->up();
        $migracion->up();

        $this->assertSame(['paqueteria'], $proyecto->fresh()->modulos_deshabilitados);
    }

    private function migracion(): object
    {
        return require database_path(
            'migrations/2026_12_03_000001_remove_personas_externas_oficios_from_proyectos.php'
        );
    }
}
