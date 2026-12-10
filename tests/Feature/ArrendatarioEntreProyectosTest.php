<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\Proyecto;
use App\Models\SolicitudResidente;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Ciclo del arrendatario entre proyectos: un arrendatario arrienda una sola
 * unidad a nivel global; al liberarlo pierde el acceso al proyecto, queda
 * huérfano y otro proyecto puede anexarlo.
 */
class ArrendatarioEntreProyectosTest extends TestCase
{
    use RefreshDatabase;

    public function test_flujo_completo_liberar_en_a_y_anexar_en_b(): void
    {
        $a = $this->proyecto('Alfa');
        $b = $this->proyecto('Beta');
        $adminA = $this->admin($a);
        $adminB = $this->admin($b);
        $unidadA = $this->unidad($a);
        $unidadB = $this->unidad($b);
        $arrendatario = $this->residente('arrienda@example.test');
        $this->arrendarEn($arrendatario, $a, $unidadA);

        Sanctum::actingAs($arrendatario);
        $this->getJson('/api/mis-proyectos')->assertOk()->assertJsonCount(1, 'proyectos');

        Sanctum::actingAs($adminA);
        $this->postJson(
            "/api/admin/cambio-unidad/unidades/{$unidadA->getKey()}/liberar",
            [],
            $this->cabecera($a),
        )->assertOk()->assertJsonPath('liberados', 1);

        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $a->getKey(),
            'usuario_id' => $arrendatario->getKey(),
            'estado' => 'inactivo',
        ]);

        Sanctum::actingAs($arrendatario);
        $this->getJson('/api/mis-proyectos')->assertOk()->assertJsonCount(0, 'proyectos');
        $this->assertSinAccesoA($a);

        Sanctum::actingAs($adminB);
        $this->getJson(
            '/api/admin/cambio-unidad/residentes-sin-unidad?email=arrienda',
            $this->cabecera($b),
        )
            ->assertOk()
            ->assertJsonCount(1, 'residentes')
            ->assertJsonPath('residentes.0.email', 'arrienda@example.test');

        $this->postJson('/api/admin/cambio-unidad/anexar', [
            'usuario_id' => $arrendatario->getKey(),
            'unidad_principal_id' => $unidadB->getKey(),
            'tipo_vinculo' => 'arrendatario',
        ], $this->cabecera($b))->assertCreated();

        Sanctum::actingAs($arrendatario);
        $this->getJson('/api/mis-proyectos')
            ->assertOk()
            ->assertJsonCount(1, 'proyectos')
            ->assertJsonPath('proyectos.0.id', (string) $b->getKey());
        $this->assertSinAccesoA($a);
    }

    public function test_conserva_el_acceso_si_le_queda_otro_vinculo_en_el_proyecto(): void
    {
        $a = $this->proyecto('Alfa');
        $adminA = $this->admin($a);
        $arrendada = $this->unidad($a);
        $propia = $this->unidad($a);
        $usuario = $this->residente('doble@example.test');
        $this->arrendarEn($usuario, $a, $arrendada);
        $this->vincular($usuario, $propia, 'propietario');

        Sanctum::actingAs($adminA);
        $this->postJson(
            "/api/admin/cambio-unidad/unidades/{$arrendada->getKey()}/liberar",
            [],
            $this->cabecera($a),
        )->assertOk();

        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $a->getKey(),
            'usuario_id' => $usuario->getKey(),
            'estado' => 'activo',
        ]);
    }

    public function test_limpia_el_proyecto_legado_al_quedar_sin_vinculos(): void
    {
        $a = $this->proyecto('Alfa');
        $adminA = $this->admin($a);
        $unidad = $this->unidad($a);
        $arrendatario = $this->residente('legado@example.test');
        $arrendatario->update(['proyecto_id' => $a->getKey()]);
        $this->arrendarEn($arrendatario, $a, $unidad);

        Sanctum::actingAs($adminA);
        $this->postJson(
            "/api/admin/cambio-unidad/unidades/{$unidad->getKey()}/liberar",
            [],
            $this->cabecera($a),
        )->assertOk();

        $this->assertNull($arrendatario->refresh()->proyecto_id);

        Sanctum::actingAs($arrendatario);
        $this->assertSinAccesoA($a);
    }

    public function test_no_vincula_como_arrendatario_a_quien_ya_arrienda_otra_unidad(): void
    {
        $a = $this->proyecto('Alfa');
        $b = $this->proyecto('Beta');
        $adminB = $this->admin($b);
        $unidadB = $this->unidad($b);
        $arrendatario = $this->residente('ocupado@example.test');
        $this->arrendarEn($arrendatario, $a, $this->unidad($a));

        Sanctum::actingAs($adminB);
        $this->postJson("/api/admin/unidades/{$unidadB->getKey()}/vinculos", [
            'usuario_id' => $arrendatario->getKey(),
            'tipo_vinculo' => 'arrendatario',
            'fecha_inicio' => now()->toDateString(),
        ], $this->cabecera($b))->assertStatus(409);

        $this->assertDatabaseMissing('unidad_usuario', [
            'unidad_principal_id' => $unidadB->getKey(),
            'usuario_id' => $arrendatario->getKey(),
        ]);
    }

    public function test_aprobar_solicitud_de_arrendatario_que_ya_arrienda_falla_sin_vincular(): void
    {
        $a = $this->proyecto('Alfa');
        $b = $this->proyecto('Beta');
        $adminB = $this->admin($b);
        $unidadB = $this->unidad($b);
        $arrendatario = $this->residente('solicita@example.test');
        $this->arrendarEn($arrendatario, $a, $this->unidad($a));

        $solicitud = SolicitudResidente::query()->create([
            'proyecto_id' => $b->getKey(),
            'unidad_principal_id' => $unidadB->getKey(),
            'tipo_solicitud' => 'arrendatario',
            'origen' => 'seeder',
            'estado' => 'pendiente',
        ]);
        $solicitud->personas()->create([
            'usuario_id' => $arrendatario->getKey(),
            'nombre' => $arrendatario->nombre,
            'rut' => '16000000-0',
            'email' => $arrendatario->email,
            'telefono' => '+56970000001',
            'telefono_emergencia' => '+56971111111',
            'nombre_emergencia' => 'Contacto',
            'tipo_vinculo' => 'arrendatario',
            'es_principal' => true,
        ]);

        Sanctum::actingAs($adminB);
        $this->postJson(
            '/api/admin/solicitudes-residentes/'.$solicitud->getKey().'/aprobar',
            [],
            $this->cabecera($b),
        )->assertStatus(422);

        $this->assertDatabaseMissing('unidad_usuario', [
            'unidad_principal_id' => $unidadB->getKey(),
            'usuario_id' => $arrendatario->getKey(),
        ]);
        $this->assertDatabaseHas('solicitudes_residente', [
            'id' => $solicitud->getKey(),
            'estado' => 'pendiente',
        ]);
    }

    public function test_un_mismo_arriendo_puede_renovarse_en_la_misma_unidad(): void
    {
        $a = $this->proyecto('Alfa');
        $adminA = $this->admin($a);
        $unidad = $this->unidad($a);
        $arrendatario = $this->residente('renueva@example.test');
        $this->arrendarEn($arrendatario, $a, $unidad);

        Sanctum::actingAs($adminA);
        $this->postJson("/api/admin/unidades/{$unidad->getKey()}/vinculos", [
            'usuario_id' => $arrendatario->getKey(),
            'tipo_vinculo' => 'arrendatario',
            'fecha_inicio' => now()->toDateString(),
        ], $this->cabecera($a))->assertCreated();
    }

    public function test_cerrar_el_vinculo_tambien_revoca_el_acceso(): void
    {
        $a = $this->proyecto('Alfa');
        $adminA = $this->admin($a);
        $unidad = $this->unidad($a);
        $arrendatario = $this->residente('cierre@example.test');
        $vinculo = $this->arrendarEn($arrendatario, $a, $unidad);

        Sanctum::actingAs($adminA);
        $this->deleteJson("/api/admin/vinculos/{$vinculo->getKey()}", [], $this->cabecera($a))
            ->assertSuccessful();

        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $a->getKey(),
            'usuario_id' => $arrendatario->getKey(),
            'estado' => 'inactivo',
        ]);

        Sanctum::actingAs($arrendatario);
        $this->getJson('/api/mis-proyectos')->assertOk()->assertJsonCount(0, 'proyectos');
    }

    private function assertSinAccesoA(Proyecto $proyecto): void
    {
        $status = $this->getJson('/api/dashboard/funciones', $this->cabecera($proyecto))->status();

        $this->assertContains($status, [403, 404], "Se esperaba sin acceso al proyecto, se obtuvo {$status}.");
    }

    private function proyecto(string $nombre): Proyecto
    {
        return Proyecto::factory()->create(['nombre' => $nombre, 'estado' => 'completo']);
    }

    private function admin(Proyecto $proyecto): User
    {
        $admin = User::factory()->administrador()->create(['proyecto_id' => $proyecto->getKey()]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return $admin;
    }

    private function unidad(Proyecto $proyecto): UnidadPrincipal
    {
        $agrupacion = Agrupacion::factory()->for($proyecto)->create();

        return UnidadPrincipal::factory()->for($agrupacion)->create();
    }

    private function residente(string $email): User
    {
        return User::factory()->create([
            'rol' => 'residente',
            'email' => $email,
            'proyecto_id' => null,
        ]);
    }

    private function arrendarEn(User $usuario, Proyecto $proyecto, UnidadPrincipal $unidad): UnidadUsuario
    {
        $usuario->proyectos()->syncWithoutDetaching([
            $proyecto->getKey() => ['rol' => 'residente', 'estado' => 'activo'],
        ]);

        return $this->vincular($usuario, $unidad, 'arrendatario');
    }

    private function vincular(User $usuario, UnidadPrincipal $unidad, string $tipo): UnidadUsuario
    {
        return UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $usuario->getKey(),
            'tipo_vinculo' => $tipo,
            'fecha_inicio' => now()->subMonth()->toDateString(),
            'es_actual' => true,
        ]);
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
