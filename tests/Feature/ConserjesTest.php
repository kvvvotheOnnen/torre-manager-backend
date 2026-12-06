<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\Proyecto;
use App\Models\ProyectoUsuario;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ConserjesTest extends TestCase
{
    use RefreshDatabase;

    private Proyecto $proyecto;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->proyecto = Proyecto::factory()->create([
            'modulos' => ['infraestructura', 'instalaciones_extra', 'control_acceso', 'gastos_comunes'],
            'modulos_deshabilitados' => [],
        ]);

        $this->admin = User::factory()->administrador()->create();
        $this->admin->proyectos()->attach($this->proyecto, [
            'rol' => 'administrador',
            'estado' => 'activo',
        ]);

        Sanctum::actingAs($this->admin);
    }

    public function test_el_administrador_crea_un_conserje_en_el_proyecto_activo(): void
    {
        $respuesta = $this->postJson('/api/admin/conserjes', [
            'nombre' => 'Conserje Uno',
            'email' => 'conserje1@example.test',
            'password' => 'password123',
            'rut' => '12345678-5',
        ], $this->cabecera())->assertCreated();

        $respuesta
            ->assertJsonPath('vinculado', false)
            ->assertJsonPath('conserje.estado', 'activo')
            ->assertJsonPath('conserje.email', 'conserje1@example.test');

        $usuario = User::query()->where('email', 'conserje1@example.test')->firstOrFail();

        $this->assertSame('conserje', $usuario->rol);
        $this->assertTrue(Hash::check('password123', $usuario->password));
        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $this->proyecto->getKey(),
            'usuario_id' => $usuario->getKey(),
            'rol' => 'conserje',
            'estado' => 'activo',
        ]);
        $this->assertSame(1, $usuario->proyectos()->count());
    }

    public function test_un_conserje_existente_se_vincula_a_un_segundo_proyecto(): void
    {
        $this->crearConserje('conserje2@example.test', '12345678-5');

        $otroProyecto = Proyecto::factory()->create();
        $this->admin->proyectos()->attach($otroProyecto, [
            'rol' => 'administrador',
            'estado' => 'activo',
        ]);

        $respuesta = $this->postJson('/api/admin/conserjes/vincular', [
            'email' => 'conserje2@example.test',
        ], ['X-Proyecto-Id' => (string) $otroProyecto->getKey()])->assertOk();

        $respuesta->assertJsonPath('vinculado', true);

        $usuario = User::query()->where('email', 'conserje2@example.test')->firstOrFail();

        $this->assertSame(1, User::query()->where('email', 'conserje2@example.test')->count());
        $this->assertSame(2, $usuario->proyectos()->count());
        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $otroProyecto->getKey(),
            'usuario_id' => $usuario->getKey(),
            'rol' => 'conserje',
            'estado' => 'activo',
        ]);
    }

    public function test_no_vincula_cuentas_de_residente_ni_de_administrador(): void
    {
        $residente = User::factory()->create([
            'rol' => 'residente',
            'email' => 'residente@example.test',
        ]);

        $this->postJson('/api/admin/conserjes/vincular', [
            'email' => $residente->email,
        ], $this->cabecera())->assertStatus(422);

        $otroAdmin = User::factory()->administrador()->create([
            'email' => 'admin2@example.test',
        ]);

        $this->postJson('/api/admin/conserjes/vincular', [
            'email' => $otroAdmin->email,
        ], $this->cabecera())->assertStatus(422);
    }

    public function test_rechaza_email_y_rut_duplicados_al_crear(): void
    {
        User::factory()->create([
            'rol' => 'residente',
            'email' => 'duplicado@example.test',
            'rut' => '11111111-1',
        ]);

        $this->postJson('/api/admin/conserjes', [
            'nombre' => 'Duplicado',
            'email' => 'duplicado@example.test',
            'password' => 'password123',
            'rut' => '12345678-5',
        ], $this->cabecera())->assertStatus(409);

        $this->postJson('/api/admin/conserjes', [
            'nombre' => 'Rut Duplicado',
            'email' => 'nuevo@example.test',
            'password' => 'password123',
            'rut' => '11111111-1',
        ], $this->cabecera())->assertStatus(422);
    }

    public function test_aisla_la_gestion_por_proyecto_y_por_capacidad(): void
    {
        $otroProyecto = Proyecto::factory()->create();

        $this->getJson('/api/admin/conserjes', [
            'X-Proyecto-Id' => (string) $otroProyecto->getKey(),
        ])->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['rol' => 'residente']));

        $this->getJson('/api/admin/conserjes', $this->cabecera())->assertForbidden();
    }

    public function test_respeta_el_modulo_deshabilitado(): void
    {
        $this->proyecto->update([
            'modulos_deshabilitados' => ['registro_conserjes'],
        ]);

        $this->getJson('/api/admin/conserjes', $this->cabecera())->assertForbidden();
    }

    public function test_la_funcion_de_conserjes_esta_disponible_para_el_administrador(): void
    {
        $respuesta = $this->getJson('/api/dashboard/funciones', $this->cabecera())
            ->assertOk();

        $funcion = collect($respuesta->json('funciones'))
            ->firstWhere('id', 'registro_conserjes');

        $this->assertNotNull($funcion);
        $this->assertTrue($funcion['acciones']['gestionar']);
    }

    public function test_desactiva_solo_la_membresia_del_proyecto_activo(): void
    {
        $this->crearConserje('conserje3@example.test', '12345678-5');

        $usuario = User::query()->where('email', 'conserje3@example.test')->firstOrFail();
        $otroProyecto = Proyecto::factory()->create();
        $this->admin->proyectos()->attach($otroProyecto, [
            'rol' => 'administrador',
            'estado' => 'activo',
        ]);
        $this->postJson('/api/admin/conserjes/vincular', [
            'email' => $usuario->email,
        ], ['X-Proyecto-Id' => (string) $otroProyecto->getKey()])->assertOk();

        $this->patchJson(
            "/api/admin/conserjes/{$usuario->getKey()}/estado",
            ['estado' => 'inactivo'],
            $this->cabecera(),
        )->assertOk()->assertJsonPath('conserje.estado', 'inactivo');

        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $this->proyecto->getKey(),
            'usuario_id' => $usuario->getKey(),
            'rol' => 'conserje',
            'estado' => 'inactivo',
        ]);
        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $otroProyecto->getKey(),
            'usuario_id' => $usuario->getKey(),
            'rol' => 'conserje',
            'estado' => 'activo',
        ]);
    }

    public function test_el_staff_no_puede_recibir_vinculos_de_unidad(): void
    {
        $this->crearConserje('conserje4@example.test', '12345678-5');
        $usuario = User::query()->where('email', 'conserje4@example.test')->firstOrFail();
        $unidad = $this->crearUnidad($this->proyecto);

        $this->postJson(
            "/api/admin/unidades/{$unidad->getKey()}/vinculos",
            [
                'usuario_id' => $usuario->getKey(),
                'tipo_vinculo' => 'arrendatario',
                'fecha_inicio' => '2026-01-01',
            ],
            $this->cabecera(),
        )->assertStatus(422);
    }

    public function test_la_auditoria_reporta_mezclas_sin_modificarlas(): void
    {
        $unidad = $this->crearUnidad($this->proyecto);
        $mixto = User::factory()->administrador()->create();
        ProyectoUsuario::query()->create([
            'proyecto_id' => $this->proyecto->getKey(),
            'usuario_id' => $mixto->getKey(),
            'rol' => 'administrador',
            'estado' => 'activo',
        ]);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $mixto->getKey(),
            'tipo_vinculo' => 'residente',
            'fecha_inicio' => '2026-01-01',
            'es_actual' => true,
        ]);

        $this->artisan('staff:auditar-mezclas')->assertSuccessful();

        $this->assertDatabaseHas('unidad_usuario', [
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $mixto->getKey(),
            'es_actual' => true,
        ]);
    }

    public function test_no_permite_asignar_como_administrador_a_una_cuenta_con_ocupacion(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        Sanctum::actingAs($superadmin);

        $unidad = $this->crearUnidad($this->proyecto);
        $mixto = User::factory()->administrador()->create();
        ProyectoUsuario::query()->create([
            'proyecto_id' => $this->proyecto->getKey(),
            'usuario_id' => $mixto->getKey(),
            'rol' => 'administrador',
            'estado' => 'activo',
        ]);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $mixto->getKey(),
            'tipo_vinculo' => 'residente',
            'fecha_inicio' => '2026-01-01',
            'es_actual' => true,
        ]);

        $this->putJson("/api/superadmin/proyectos/{$this->proyecto->getKey()}", [
            'nombre' => 'Proyecto actualizado',
            'descripcion' => null,
            'modulos' => ['infraestructura'],
            'modulos_deshabilitados' => [],
            'instalaciones' => [],
            'admin_ids' => [$mixto->getKey()],
        ])->assertStatus(422);
    }

    private function crearConserje(string $email, string $rut): void
    {
        $this->postJson('/api/admin/conserjes', [
            'nombre' => 'Conserje de prueba',
            'email' => $email,
            'password' => 'password123',
            'rut' => $rut,
        ], $this->cabecera())->assertCreated();
    }

    private function crearUnidad(Proyecto $proyecto): UnidadPrincipal
    {
        $agrupacion = Agrupacion::factory()->for($proyecto)->create();

        return UnidadPrincipal::factory()->for($agrupacion)->create();
    }

    /** @return array<string, string> */
    private function cabecera(): array
    {
        return ['X-Proyecto-Id' => (string) $this->proyecto->getKey()];
    }
}
