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

/**
 * Un propietario registrado solicita otra unidad (en su proyecto u otro).
 * Solo se ofrecen y aceptan unidades disponibles; las ocupadas debe
 * liberarlas antes un administrador.
 */
class SolicitarUnidadAdicionalTest extends TestCase
{
    use RefreshDatabase;

    public function test_propietario_solicita_unidad_en_otro_proyecto_y_al_aprobar_accede(): void
    {
        $a = $this->proyecto('Alfa');
        $b = $this->proyecto('Beta');
        $adminB = $this->admin($b);
        $propietario = $this->propietarioEn($a);
        $unidadB = $this->unidad($b);

        Sanctum::actingAs($propietario);
        $id = $this->postJson('/api/solicitudes-unidad', [
            'proyecto_id' => $b->getKey(),
            'unidad_principal_id' => $unidadB->getKey(),
            'tipo_vinculo' => 'propietario',
        ])->assertCreated()->assertJsonPath('estado', 'pendiente')->json('id');

        $this->assertDatabaseHas('solicitudes_residente', [
            'id' => $id,
            'proyecto_id' => $b->getKey(),
            'origen' => 'propietario',
            'estado' => 'pendiente',
            'solicitado_por_id' => $propietario->getKey(),
        ]);
        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $adminB->getKey(),
            'proyecto_id' => $b->getKey(),
            'tipo' => 'solicitudes',
        ]);

        Sanctum::actingAs($adminB);
        $this->postJson("/api/admin/solicitudes-residentes/{$id}/aprobar", [], $this->cabecera($b))
            ->assertOk();

        $this->assertDatabaseHas('unidad_usuario', [
            'unidad_principal_id' => $unidadB->getKey(),
            'usuario_id' => $propietario->getKey(),
            'tipo_vinculo' => 'propietario',
            'es_actual' => true,
        ]);

        Sanctum::actingAs($propietario);
        $this->getJson('/api/mis-proyectos')->assertOk()->assertJsonCount(2, 'proyectos');
    }

    public function test_lista_solo_unidades_disponibles_segun_el_tipo(): void
    {
        $a = $this->proyecto('Alfa');
        $b = $this->proyecto('Beta');
        $propietario = $this->propietarioEn($a);

        $libre = $this->unidad($b);
        $conDueno = $this->unidad($b);
        $this->vincular($this->usuario('otro.dueno@example.test'), $conDueno, 'propietario');
        $arrendada = $this->unidad($b);
        $this->vincular($this->usuario('arrienda@example.test'), $arrendada, 'arrendatario');

        Sanctum::actingAs($propietario);

        $propiedad = collect($this->getJson("/api/solicitudes-unidad/proyectos/{$b->getKey()}/unidades?tipo=propietario")
            ->assertOk()->json('unidades'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing(
            [(string) $libre->getKey(), (string) $arrendada->getKey()],
            $propiedad,
        );

        $arriendo = collect($this->getJson("/api/solicitudes-unidad/proyectos/{$b->getKey()}/unidades?tipo=arrendatario")
            ->assertOk()->json('unidades'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing(
            [(string) $libre->getKey(), (string) $conDueno->getKey()],
            $arriendo,
        );
    }

    public function test_lista_proyectos_omite_los_que_no_reciben_solicitudes(): void
    {
        $a = $this->proyecto('Alfa');
        $this->proyecto('Beta');
        Proyecto::factory()->create([
            'nombre' => 'Gamma',
            'estado' => 'completo',
            'modulos_deshabilitados' => ['solicitudes_residente'],
        ]);
        $propietario = $this->propietarioEn($a);

        Sanctum::actingAs($propietario);
        $nombres = collect($this->getJson('/api/solicitudes-unidad/proyectos')->assertOk()->json('proyectos'))
            ->pluck('nombre')->all();

        $this->assertEqualsCanonicalizing(['Alfa', 'Beta'], $nombres);
    }

    public function test_ocupante_que_no_es_propietario_no_puede_solicitar(): void
    {
        $a = $this->proyecto('Alfa');
        $unidad = $this->unidad($a);
        $arrendatario = $this->usuario('solo.arrienda@example.test');
        $arrendatario->proyectos()->attach($a, ['rol' => 'residente', 'estado' => 'activo']);
        $this->vincular($arrendatario, $unidad, 'arrendatario');

        Sanctum::actingAs($arrendatario);
        $this->getJson('/api/solicitudes-unidad/proyectos')->assertForbidden();
        $this->postJson('/api/solicitudes-unidad', [
            'proyecto_id' => $a->getKey(),
            'unidad_principal_id' => $this->unidad($a)->getKey(),
            'tipo_vinculo' => 'propietario',
        ])->assertForbidden();
    }

    public function test_usuario_sin_vinculo_no_puede_solicitar(): void
    {
        $a = $this->proyecto('Alfa');
        $usuario = $this->usuario('sin.vinculo@example.test');

        Sanctum::actingAs($usuario);
        $this->postJson('/api/solicitudes-unidad', [
            'proyecto_id' => $a->getKey(),
            'unidad_principal_id' => $this->unidad($a)->getKey(),
            'tipo_vinculo' => 'propietario',
        ])->assertForbidden();

        $this->assertDatabaseCount('solicitudes_residente', 0);
    }

    public function test_no_acepta_una_unidad_ocupada_aunque_se_pida_directo_por_api(): void
    {
        $a = $this->proyecto('Alfa');
        $propietario = $this->propietarioEn($a);
        $ocupada = $this->unidad($a);
        $this->vincular($this->usuario('dueno.actual@example.test'), $ocupada, 'propietario');

        Sanctum::actingAs($propietario);
        $this->postJson('/api/solicitudes-unidad', [
            'proyecto_id' => $a->getKey(),
            'unidad_principal_id' => $ocupada->getKey(),
            'tipo_vinculo' => 'propietario',
        ])->assertStatus(422);

        $this->assertDatabaseCount('solicitudes_residente', 0);
    }

    public function test_no_acepta_unidad_de_otro_proyecto(): void
    {
        $a = $this->proyecto('Alfa');
        $b = $this->proyecto('Beta');
        $propietario = $this->propietarioEn($a);

        Sanctum::actingAs($propietario);
        $this->postJson('/api/solicitudes-unidad', [
            'proyecto_id' => $b->getKey(),
            'unidad_principal_id' => $this->unidad($a)->getKey(),
            'tipo_vinculo' => 'propietario',
        ])->assertStatus(422);
    }

    public function test_no_puede_pedir_arriendo_si_ya_arrienda_otra_unidad(): void
    {
        $a = $this->proyecto('Alfa');
        $propietario = $this->propietarioEn($a);
        $this->vincular($propietario, $this->unidad($a), 'arrendatario');

        Sanctum::actingAs($propietario);
        $this->postJson('/api/solicitudes-unidad', [
            'proyecto_id' => $a->getKey(),
            'unidad_principal_id' => $this->unidad($a)->getKey(),
            'tipo_vinculo' => 'arrendatario',
        ])->assertStatus(422);
    }

    public function test_puede_pedir_su_primer_arriendo(): void
    {
        $a = $this->proyecto('Alfa');
        $propietario = $this->propietarioEn($a);

        Sanctum::actingAs($propietario);
        $this->postJson('/api/solicitudes-unidad', [
            'proyecto_id' => $a->getKey(),
            'unidad_principal_id' => $this->unidad($a)->getKey(),
            'tipo_vinculo' => 'arrendatario',
        ])->assertCreated();
    }

    public function test_no_admite_tipo_residente(): void
    {
        $a = $this->proyecto('Alfa');
        $propietario = $this->propietarioEn($a);

        Sanctum::actingAs($propietario);
        $this->postJson('/api/solicitudes-unidad', [
            'proyecto_id' => $a->getKey(),
            'unidad_principal_id' => $this->unidad($a)->getKey(),
            'tipo_vinculo' => 'residente',
        ])->assertStatus(422);
    }

    public function test_rechaza_solicitud_pendiente_duplicada(): void
    {
        $a = $this->proyecto('Alfa');
        $propietario = $this->propietarioEn($a);
        $unidad = $this->unidad($a);
        $datos = [
            'proyecto_id' => $a->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'tipo_vinculo' => 'propietario',
        ];

        Sanctum::actingAs($propietario);
        $this->postJson('/api/solicitudes-unidad', $datos)->assertCreated();
        $this->postJson('/api/solicitudes-unidad', $datos)->assertStatus(409);

        $this->assertDatabaseCount('solicitudes_residente', 1);
    }

    public function test_si_la_unidad_se_ocupa_antes_de_aprobar_no_reemplaza_a_nadie(): void
    {
        $a = $this->proyecto('Alfa');
        $adminA = $this->admin($a);
        $propietario = $this->propietarioEn($a);
        $unidad = $this->unidad($a);

        Sanctum::actingAs($propietario);
        $id = $this->postJson('/api/solicitudes-unidad', [
            'proyecto_id' => $a->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'tipo_vinculo' => 'propietario',
        ])->assertCreated()->json('id');

        $otro = $this->usuario('se.adelanto@example.test');
        $this->vincular($otro, $unidad, 'propietario');

        Sanctum::actingAs($adminA);
        $this->postJson("/api/admin/solicitudes-residentes/{$id}/aprobar", [], $this->cabecera($a))
            ->assertStatus(422);

        $this->assertDatabaseHas('unidad_usuario', [
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $otro->getKey(),
            'tipo_vinculo' => 'propietario',
            'es_actual' => true,
        ]);
        $this->assertDatabaseHas('solicitudes_residente', ['id' => $id, 'estado' => 'pendiente']);
    }

    public function test_la_funcion_aparece_en_el_dashboard_del_propietario(): void
    {
        $a = $this->proyecto('Alfa');
        $propietario = $this->propietarioEn($a);

        Sanctum::actingAs($propietario);
        $ids = collect($this->getJson('/api/dashboard/funciones', $this->cabecera($a))
            ->assertOk()->json('funciones'))->pluck('id')->all();

        $this->assertContains('solicitar_unidad', $ids);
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

    private function usuario(string $email): User
    {
        return User::factory()->create([
            'rol' => 'residente',
            'email' => $email,
            'proyecto_id' => null,
        ]);
    }

    private function propietarioEn(Proyecto $proyecto): User
    {
        $usuario = $this->usuario('propietario@example.test');
        $usuario->update(['rol' => 'propietario']);
        $usuario->proyectos()->attach($proyecto, ['rol' => 'propietario', 'estado' => 'activo']);
        $this->vincular($usuario, $this->unidad($proyecto), 'propietario');

        return $usuario;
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
