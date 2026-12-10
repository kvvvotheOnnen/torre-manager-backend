<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MisProyectosTest extends TestCase
{
    use RefreshDatabase;

    public function test_propietario_con_unidades_en_dos_proyectos_ve_ambos_con_sus_unidades(): void
    {
        $alfa = Proyecto::factory()->create(['nombre' => 'Alfa']);
        $beta = Proyecto::factory()->create(['nombre' => 'Beta']);
        $unidadAlfa = $this->unidad($alfa, 'Torre A', '1203');
        $unidadBeta = $this->unidad($beta, 'Torre B', '501');

        $propietario = User::factory()->create(['rol' => 'propietario']);
        // Membresía solo en Alfa; en Beta el acceso viene únicamente por la unidad.
        $propietario->proyectos()->attach($alfa, ['rol' => 'propietario', 'estado' => 'activo']);
        $this->vincular($propietario, $unidadAlfa, 'propietario');
        $this->vincular($propietario, $unidadBeta, 'propietario');

        Sanctum::actingAs($propietario);

        $this->getJson('/api/mis-proyectos')
            ->assertOk()
            ->assertJsonCount(2, 'proyectos')
            ->assertJsonPath('proyectos.0.id', (string) $alfa->getKey())
            ->assertJsonPath('proyectos.0.rol', 'propietario')
            ->assertJsonPath('proyectos.0.unidades.0.unidad', '1203')
            ->assertJsonPath('proyectos.0.unidades.0.agrupacion', 'Torre A')
            ->assertJsonPath('proyectos.0.unidades.0.tipo_vinculo', 'propietario')
            ->assertJsonPath('proyectos.1.id', (string) $beta->getKey())
            ->assertJsonPath('proyectos.1.unidades.0.unidad', '501')
            ->assertJsonCount(1, 'proyectos.1.unidades');
    }

    public function test_no_lista_proyectos_sin_vinculo_ni_membresia(): void
    {
        $propio = Proyecto::factory()->create(['nombre' => 'Propio']);
        $ajeno = Proyecto::factory()->create(['nombre' => 'Ajeno']);
        $this->unidad($ajeno, 'Torre Z', '999');

        $residente = User::factory()->create(['rol' => 'residente']);
        $this->vincular($residente, $this->unidad($propio, 'Torre A', '101'), 'arrendatario');

        Sanctum::actingAs($residente);

        $this->getJson('/api/mis-proyectos')
            ->assertOk()
            ->assertJsonCount(1, 'proyectos')
            ->assertJsonPath('proyectos.0.id', (string) $propio->getKey());
    }

    public function test_un_vinculo_cerrado_no_da_proyecto_ni_aparece_como_unidad(): void
    {
        $vigente = Proyecto::factory()->create(['nombre' => 'Vigente']);
        $anterior = Proyecto::factory()->create(['nombre' => 'Anterior']);

        $usuario = User::factory()->create(['rol' => 'propietario']);
        $this->vincular($usuario, $this->unidad($vigente, 'Torre A', '101'), 'propietario');
        $this->vincular($usuario, $this->unidad($vigente, 'Torre A', '102'), 'propietario', actual: false);
        $this->vincular($usuario, $this->unidad($anterior, 'Torre B', '201'), 'propietario', actual: false);

        Sanctum::actingAs($usuario);

        $this->getJson('/api/mis-proyectos')
            ->assertOk()
            ->assertJsonCount(1, 'proyectos')
            ->assertJsonPath('proyectos.0.id', (string) $vigente->getKey())
            ->assertJsonCount(1, 'proyectos.0.unidades')
            ->assertJsonPath('proyectos.0.unidades.0.unidad', '101');
    }

    public function test_admin_en_un_proyecto_y_propietario_en_otro_recibe_roles_distintos(): void
    {
        $administrado = Proyecto::factory()->create(['nombre' => 'Administrado']);
        $vivienda = Proyecto::factory()->create(['nombre' => 'Vivienda']);

        $usuario = User::factory()->create(['rol' => 'administrador']);
        $usuario->proyectos()->attach($administrado, ['rol' => 'administrador', 'estado' => 'activo']);
        $usuario->proyectos()->attach($vivienda, ['rol' => 'propietario', 'estado' => 'activo']);
        $this->vincular($usuario, $this->unidad($vivienda, 'Torre A', '301'), 'propietario');

        Sanctum::actingAs($usuario);

        $this->getJson('/api/mis-proyectos')
            ->assertOk()
            ->assertJsonCount(2, 'proyectos')
            ->assertJsonPath('proyectos.0.id', (string) $administrado->getKey())
            ->assertJsonPath('proyectos.0.rol', 'administrador')
            ->assertJsonCount(0, 'proyectos.0.unidades')
            ->assertJsonPath('proyectos.1.id', (string) $vivienda->getKey())
            ->assertJsonPath('proyectos.1.rol', 'propietario')
            ->assertJsonPath('proyectos.1.unidades.0.unidad', '301');
    }

    private function unidad(Proyecto $proyecto, string $agrupacion, string $identificador): UnidadPrincipal
    {
        $grupo = Agrupacion::query()->firstOrCreate(
            ['proyecto_id' => $proyecto->getKey(), 'nombre' => $agrupacion],
            Agrupacion::factory()->make(['proyecto_id' => $proyecto->getKey(), 'nombre' => $agrupacion])->getAttributes(),
        );

        return UnidadPrincipal::factory()->create([
            'agrupacion_id' => $grupo->getKey(),
            'identificador' => $identificador,
        ]);
    }

    private function vincular(User $usuario, UnidadPrincipal $unidad, string $tipo, bool $actual = true): void
    {
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $usuario->getKey(),
            'tipo_vinculo' => $tipo,
            'fecha_inicio' => now()->subYear()->toDateString(),
            'fecha_fin' => $actual ? null : now()->subMonth()->toDateString(),
            'es_actual' => $actual,
        ]);
    }
}
