<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Features\Auth\Domain\Entities\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VotacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_crea_votacion_con_opciones_por_defecto(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);

        $votacion = $this->crearVotacion($proyecto, $admin, $this->hoy(), $this->enDias(5));

        $this->assertSame('Votación de prueba', $votacion['titulo']);
        $this->assertSame('activa', $votacion['estado']);
        $this->assertSame(['Apruebo', 'Rechazo'], array_column($votacion['opciones'], 'etiqueta'));
        $this->assertDatabaseCount('votaciones', 1);
        $this->assertDatabaseCount('votacion_opciones', 2);
        $this->assertNotNull($unidad);
    }

    public function test_crear_votacion_valida_fechas_y_opciones(): void
    {
        [$proyecto] = $this->estructura();
        $admin = $this->adminDe($proyecto);

        Sanctum::actingAs($admin);

        $this->postJson('/api/votaciones', [
            'titulo' => 'Inválida',
            'descripcion' => 'Fechas invertidas',
            'fecha_inicio' => $this->enDias(5),
            'fecha_fin' => $this->enDias(1),
        ], ['X-Proyecto-Id' => (string) $proyecto->getKey()])->assertStatus(422);

        $this->postJson('/api/votaciones', [
            'titulo' => 'Inválida',
            'descripcion' => 'Opciones repetidas',
            'fecha_inicio' => $this->hoy(),
            'fecha_fin' => $this->enDias(5),
            'opciones' => ['Sí', 'Sí'],
        ], ['X-Proyecto-Id' => (string) $proyecto->getKey()])->assertStatus(422);

        $this->postJson('/api/votaciones', [
            'titulo' => 'Inválida',
            'descripcion' => 'Tres opciones',
            'fecha_inicio' => $this->hoy(),
            'fecha_fin' => $this->enDias(5),
            'opciones' => ['A', 'B', 'C'],
        ], ['X-Proyecto-Id' => (string) $proyecto->getKey()])->assertStatus(422);
    }

    public function test_residente_no_puede_crear_votacion(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $propietario = $this->propietarioDe($proyecto, $unidad);

        Sanctum::actingAs($propietario);

        $this->postJson('/api/votaciones', [
            'titulo' => 'No permitida',
            'descripcion' => 'Un residente no puede crear.',
            'fecha_inicio' => $this->hoy(),
            'fecha_fin' => $this->enDias(5),
        ], ['X-Proyecto-Id' => (string) $proyecto->getKey()])->assertForbidden();
    }

    public function test_propietario_puede_votar_una_sola_vez(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $propietario = $this->propietarioDe($proyecto, $unidad);

        $votacion = $this->crearVotacion($proyecto, $admin, $this->hoy(), $this->enDias(5));
        $opcionId = $votacion['opciones'][0]['id'];

        Sanctum::actingAs($propietario);

        $this->postJson(
            "/api/votaciones/{$votacion['id']}/voto",
            ['opcion_id' => $opcionId],
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )
            ->assertOk()
            ->assertJsonPath('votacion.ya_voto', true)
            ->assertJsonPath('votacion.puede_votar', false)
            ->assertJsonPath('votacion.total_votos', 1);

        $this->postJson(
            "/api/votaciones/{$votacion['id']}/voto",
            ['opcion_id' => $opcionId],
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )->assertStatus(409);

        $this->assertDatabaseCount('votacion_votos', 1);
    }

    public function test_arrendatario_no_puede_votar(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $arrendatario = $this->arrendatarioDe($proyecto, $unidad);

        $votacion = $this->crearVotacion($proyecto, $admin, $this->hoy(), $this->enDias(5));

        Sanctum::actingAs($arrendatario);

        $this->postJson(
            "/api/votaciones/{$votacion['id']}/voto",
            ['opcion_id' => $votacion['opciones'][0]['id']],
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )->assertForbidden();

        $this->assertDatabaseCount('votacion_votos', 0);
    }

    public function test_propietario_con_membresia_residente_puede_votar(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $propietario = $this->propietarioDe($proyecto, $unidad, 'residente');

        $votacion = $this->crearVotacion($proyecto, $admin, $this->hoy(), $this->enDias(5));

        Sanctum::actingAs($propietario);

        $this->postJson(
            "/api/votaciones/{$votacion['id']}/voto",
            ['opcion_id' => $votacion['opciones'][1]['id']],
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )->assertOk();

        $this->assertDatabaseCount('votacion_votos', 1);
    }

    public function test_no_se_puede_votar_en_votacion_programada_o_cerrada(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $propietario = $this->propietarioDe($proyecto, $unidad);

        $programada = $this->crearVotacion($proyecto, $admin, $this->enDias(2), $this->enDias(6));

        Sanctum::actingAs($propietario);

        $this->postJson(
            "/api/votaciones/{$programada['id']}/voto",
            ['opcion_id' => $programada['opciones'][0]['id']],
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )->assertStatus(422);

        $activa = $this->crearVotacion($proyecto, $admin, $this->hoy(), $this->enDias(3));

        $this->travel(10)->days();

        Sanctum::actingAs($propietario);

        $this->postJson(
            "/api/votaciones/{$activa['id']}/voto",
            ['opcion_id' => $activa['opciones'][0]['id']],
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )->assertStatus(422);
    }

    public function test_opcion_de_otra_votacion_es_rechazada(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $propietario = $this->propietarioDe($proyecto, $unidad);

        $votacionA = $this->crearVotacion($proyecto, $admin, $this->hoy(), $this->enDias(5));
        $votacionB = $this->crearVotacion($proyecto, $admin, $this->hoy(), $this->enDias(5));

        Sanctum::actingAs($propietario);

        $this->postJson(
            "/api/votaciones/{$votacionA['id']}/voto",
            ['opcion_id' => $votacionB['opciones'][0]['id']],
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )->assertStatus(422);
    }

    public function test_usuario_de_otro_proyecto_no_puede_votar(): void
    {
        [$proyectoA, $unidadA] = $this->estructura('Proyecto A');
        [$proyectoB, $unidadB] = $this->estructura('Proyecto B');
        $admin = $this->adminDe($proyectoA);
        $ajeno = $this->propietarioDe($proyectoB, $unidadB);

        $votacion = $this->crearVotacion($proyectoA, $admin, $this->hoy(), $this->enDias(5));

        Sanctum::actingAs($ajeno);

        $this->postJson(
            "/api/votaciones/{$votacion['id']}/voto",
            ['opcion_id' => $votacion['opciones'][0]['id']],
            ['X-Proyecto-Id' => (string) $proyectoA->getKey()],
        )->assertForbidden();
    }

    public function test_resultados_solo_visibles_al_cerrar_para_residentes(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $propietario = $this->propietarioDe($proyecto, $unidad);

        $votacion = $this->crearVotacion($proyecto, $admin, $this->hoy(), $this->enDias(3));
        $opcionId = $votacion['opciones'][0]['id'];

        Sanctum::actingAs($propietario);

        $this->postJson(
            "/api/votaciones/{$votacion['id']}/voto",
            ['opcion_id' => $opcionId],
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )->assertOk();

        $this->getJson(
            '/api/votaciones?estado=activas',
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )
            ->assertOk()
            ->assertJsonPath('votaciones.0.resultados', null)
            ->assertJsonPath('votaciones.0.total_votos', 1);

        $this->travel(10)->days();

        $historial = $this->getJson(
            '/api/votaciones?estado=historial',
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )
            ->assertOk()
            ->json('votaciones');

        $this->assertCount(1, $historial);
        $this->assertSame('cerrada', $historial[0]['estado']);
        $this->assertNotNull($historial[0]['resultados']);

        $resultado = collect($historial[0]['resultados'])
            ->firstWhere('opcion_id', $opcionId);

        $this->assertSame(1, $resultado['votos']);
        $this->assertEquals(100.0, $resultado['porcentaje']);
        $this->assertArrayNotHasKey('usuario_id', $resultado);

        Sanctum::actingAs($admin);

        $this->getJson(
            '/api/votaciones?estado=activas',
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )
            ->assertOk()
            ->assertJsonPath('votaciones.0.resultados', null);
    }

    public function test_admin_ve_resultados_en_votacion_activa(): void
    {
        [$proyecto] = $this->estructura();
        $admin = $this->adminDe($proyecto);

        $votacion = $this->crearVotacion($proyecto, $admin, $this->hoy(), $this->enDias(3));

        Sanctum::actingAs($admin);

        $datos = $this->getJson(
            '/api/votaciones?estado=activas',
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )
            ->assertOk()
            ->json('votaciones.0');

        $this->assertNotNull($datos['resultados']);
        $this->assertSame($votacion['id'], $datos['id']);
        $this->assertFalse($datos['puede_votar']);
    }

    /** @return array{Proyecto, UnidadPrincipal} */
    private function estructura(string $nombre = 'Proyecto'): array
    {
        $proyecto = Proyecto::factory()->create(['nombre' => $nombre]);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Edificio '.$nombre]);
        $unidad = UnidadPrincipal::factory()->for($agrupacion)->create([
            'identificador' => $nombre.'-101',
        ]);

        return [$proyecto, $unidad];
    }

    private function adminDe(Proyecto $proyecto): User
    {
        $admin = User::factory()->administrador()->create();
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return $admin;
    }

    private function propietarioDe(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        string $rolMembresia = 'propietario',
    ): User {
        $usuario = User::factory()->create(['rol' => Rol::Propietario->value]);
        $usuario->proyectos()->attach($proyecto, ['rol' => $rolMembresia, 'estado' => 'activo']);

        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $usuario->getKey(),
            'tipo_vinculo' => 'propietario',
            'fecha_inicio' => '2026-01-01',
            'es_actual' => true,
        ]);

        return $usuario;
    }

    private function arrendatarioDe(Proyecto $proyecto, UnidadPrincipal $unidad): User
    {
        $usuario = User::factory()->create(['rol' => Rol::Residente->value]);
        $usuario->proyectos()->attach($proyecto, ['rol' => 'residente', 'estado' => 'activo']);

        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $usuario->getKey(),
            'tipo_vinculo' => 'arrendatario',
            'fecha_inicio' => '2026-01-01',
            'es_actual' => true,
        ]);

        return $usuario;
    }

    /**
     * @param  string[]  $opciones
     * @return array<string, mixed>
     */
    private function crearVotacion(
        Proyecto $proyecto,
        User $admin,
        string $inicio,
        string $fin,
        array $opciones = [],
    ): array {
        $payload = [
            'titulo' => 'Votación de prueba',
            'descripcion' => 'Descripción de la votación de prueba.',
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
        ];

        if ($opciones !== []) {
            $payload['opciones'] = $opciones;
        }

        Sanctum::actingAs($admin);

        return $this->postJson(
            '/api/votaciones',
            $payload,
            ['X-Proyecto-Id' => (string) $proyecto->getKey()],
        )
            ->assertCreated()
            ->json('votacion');
    }

    private function hoy(): string
    {
        return now()->timezone('America/Santiago')->toDateString();
    }

    private function enDias(int $dias): string
    {
        return now()->timezone('America/Santiago')->addDays($dias)->toDateString();
    }
}
