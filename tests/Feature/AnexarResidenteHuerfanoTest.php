<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Features\Acceso\Domain\Events\VinculoAsignado;
use Features\Reportes\Domain\Contracts\AgregadorReporteDiarioInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnexarResidenteHuerfanoTest extends TestCase
{
    use RefreshDatabase;

    private const FECHA = '2026-12-10';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse(self::FECHA.' 12:00:00', 'America/Santiago'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_busca_solo_residentes_huerfanos_por_prefijo_de_correo(): void
    {
        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);

        $this->usuario('residente', 'orphan1@example.test');
        $this->usuario('propietario', 'orphan2@example.test');
        $this->usuario('administrador', 'staff@example.test');
        $this->usuarioConMembresiaStaff($proyecto, 'miembro.staff@example.test');
        $this->usuarioConUnidadEnOtroProyecto('ocupado@example.test');
        $this->usuarioConUnidadEnProyecto($proyecto, 'local@example.test');

        Sanctum::actingAs($admin);

        $this->getJson(
            '/api/admin/cambio-unidad/residentes-sin-unidad?email=orphan',
            $this->cabecera($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(2, 'residentes')
            ->assertJsonPath('residentes.0.email', 'orphan1@example.test')
            ->assertJsonPath('residentes.1.email', 'orphan2@example.test');

        $this->getJson(
            '/api/admin/cambio-unidad/residentes-sin-unidad?email=ORPHAN1',
            $this->cabecera($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(1, 'residentes')
            ->assertJsonPath('residentes.0.email', 'orphan1@example.test');
    }

    public function test_rechaza_busqueda_con_menos_de_tres_caracteres(): void
    {
        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);

        Sanctum::actingAs($admin);

        $this->getJson(
            '/api/admin/cambio-unidad/residentes-sin-unidad?email=or',
            $this->cabecera($proyecto),
        )->assertStatus(422);
    }

    public function test_anexa_propietario_huerfano_a_unidad_vacia(): void
    {
        Event::fake([VinculoAsignado::class]);

        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);
        $unidad = $this->unidad($proyecto);
        $residente = $this->usuario('propietario', 'propietario.huerfano@example.test');

        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/cambio-unidad/anexar',
            [
                'usuario_id' => $residente->getKey(),
                'unidad_principal_id' => $unidad->getKey(),
                'tipo_vinculo' => 'propietario',
            ],
            $this->cabecera($proyecto),
        )
            ->assertCreated()
            ->assertJsonPath('vinculo.usuario_id', (string) $residente->getKey())
            ->assertJsonPath('vinculo.unidad_principal_id', (string) $unidad->getKey())
            ->assertJsonPath('vinculo.tipo_vinculo', 'propietario');

        $this->assertTrue(
            DB::table('unidad_usuario')
                ->where('unidad_principal_id', $unidad->getKey())
                ->where('usuario_id', $residente->getKey())
                ->where('tipo_vinculo', 'propietario')
                ->where('es_actual', true)
                ->whereDate('fecha_inicio', self::FECHA)
                ->exists(),
        );

        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $residente->getKey(),
            'rol' => 'propietario',
            'estado' => 'activo',
        ]);

        $this->assertDatabaseHas('historial_cambios_unidad_residente', [
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $admin->getKey(),
            'tipo' => 'anexar',
        ]);

        Event::assertDispatched(VinculoAsignado::class);
    }

    public function test_anexa_arrendatario_y_sincroniza_ocupante_legacy(): void
    {
        Event::fake([VinculoAsignado::class]);

        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);
        $unidad = $this->unidad($proyecto);
        $residente = $this->usuario('residente', 'arrendatario.huerfano@example.test');

        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/cambio-unidad/anexar',
            [
                'usuario_id' => $residente->getKey(),
                'unidad_principal_id' => $unidad->getKey(),
                'tipo_vinculo' => 'arrendatario',
            ],
            $this->cabecera($proyecto),
        )->assertCreated();

        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $residente->getKey(),
            'rol' => 'residente',
            'estado' => 'activo',
        ]);

        $this->assertSame(
            (int) $residente->getKey(),
            (int) DB::table('unidades_principales')->where('id', $unidad->getKey())->value('residente_id'),
        );
    }

    public function test_rechaza_unidad_ocupada(): void
    {
        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);
        $unidad = $this->unidad($proyecto);
        $ocupante = $this->usuario('residente', 'ocupante@example.test');
        $this->vincular($unidad, $ocupante, 'residente');
        $residente = $this->usuario('residente', 'huerfano@example.test');

        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/cambio-unidad/anexar',
            [
                'usuario_id' => $residente->getKey(),
                'unidad_principal_id' => $unidad->getKey(),
                'tipo_vinculo' => 'propietario',
            ],
            $this->cabecera($proyecto),
        )->assertStatus(409);
    }

    public function test_rechaza_unidad_con_propietario_aunque_no_tenga_ocupantes(): void
    {
        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);
        $unidad = $this->unidad($proyecto);
        $propietario = $this->usuario('propietario', 'propietario.existente@example.test');
        $this->vincular($unidad, $propietario, 'propietario');
        $residente = $this->usuario('residente', 'huerfano@example.test');

        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/cambio-unidad/anexar',
            [
                'usuario_id' => $residente->getKey(),
                'unidad_principal_id' => $unidad->getKey(),
                'tipo_vinculo' => 'arrendatario',
            ],
            $this->cabecera($proyecto),
        )->assertStatus(409);
    }

    public function test_rechaza_unidad_de_otro_proyecto(): void
    {
        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);
        $otroProyecto = $this->proyecto();
        $unidadAjena = $this->unidad($otroProyecto);
        $residente = $this->usuario('residente', 'huerfano@example.test');

        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/cambio-unidad/anexar',
            [
                'usuario_id' => $residente->getKey(),
                'unidad_principal_id' => $unidadAjena->getKey(),
                'tipo_vinculo' => 'arrendatario',
            ],
            $this->cabecera($proyecto),
        )->assertStatus(404);
    }

    public function test_rechaza_usuario_staff(): void
    {
        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);
        $unidad = $this->unidad($proyecto);
        $staff = $this->usuario('administrador', 'staff.anexo@example.test');

        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/cambio-unidad/anexar',
            [
                'usuario_id' => $staff->getKey(),
                'unidad_principal_id' => $unidad->getKey(),
                'tipo_vinculo' => 'propietario',
            ],
            $this->cabecera($proyecto),
        )->assertStatus(422);
    }

    public function test_rechaza_usuario_que_ya_tiene_unidad_en_otro_proyecto(): void
    {
        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);
        $unidad = $this->unidad($proyecto);
        $residente = $this->usuarioConUnidadEnOtroProyecto('ocupado.anexo@example.test');

        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/cambio-unidad/anexar',
            [
                'usuario_id' => $residente->getKey(),
                'unidad_principal_id' => $unidad->getKey(),
                'tipo_vinculo' => 'propietario',
            ],
            $this->cabecera($proyecto),
        )->assertStatus(409);
    }

    public function test_residente_no_puede_usar_anexar(): void
    {
        $proyecto = $this->proyecto();
        $residente = $this->usuario('residente', 'sin.permiso@example.test');
        $residente->proyectos()->attach($proyecto, ['rol' => 'residente', 'estado' => 'activo']);

        Sanctum::actingAs($residente);

        $this->getJson(
            '/api/admin/cambio-unidad/residentes-sin-unidad?email=orphan',
            $this->cabecera($proyecto),
        )->assertForbidden();
    }

    public function test_historial_incluye_anexos_y_reportes_lo_reflejan(): void
    {
        Event::fake([VinculoAsignado::class]);

        $proyecto = $this->proyecto();
        $admin = $this->admin($proyecto);
        $unidad = $this->unidad($proyecto);
        $residente = $this->usuario('propietario', 'reporte.anexo@example.test');

        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/cambio-unidad/anexar',
            [
                'usuario_id' => $residente->getKey(),
                'unidad_principal_id' => $unidad->getKey(),
                'tipo_vinculo' => 'propietario',
            ],
            $this->cabecera($proyecto),
        )->assertCreated();

        $this->getJson(
            '/api/admin/cambio-unidad/historial?tipo=anexar',
            $this->cabecera($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(1, 'cambios')
            ->assertJsonPath('cambios.0.tipo', 'anexar');

        $contenido = app(AgregadorReporteDiarioInterface::class)->generar(
            (string) $proyecto->getKey(),
            self::FECHA,
        );

        $cambio = $contenido->cambiosUnidad()[0];

        $this->assertSame('Anexo de residente', $cambio['tipo']);
        $this->assertStringContainsString('Residente:', $cambio['detalle']);
        $this->assertStringContainsString('Vínculo: Propietario', $cambio['detalle']);
    }

    private function proyecto(): Proyecto
    {
        return Proyecto::factory()->create(['estado' => 'completo']);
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

    private function usuario(string $rol, string $email): User
    {
        return User::factory()->create([
            'rol' => $rol,
            'email' => $email,
            'proyecto_id' => null,
        ]);
    }

    private function usuarioConMembresiaStaff(Proyecto $proyecto, string $email): User
    {
        $usuario = $this->usuario('residente', $email);
        $usuario->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return $usuario;
    }

    private function usuarioConUnidadEnOtroProyecto(string $email): User
    {
        $usuario = $this->usuario('residente', $email);
        $otroProyecto = $this->proyecto();
        $unidad = $this->unidad($otroProyecto);
        $this->vincular($unidad, $usuario, 'residente');

        return $usuario;
    }

    private function usuarioConUnidadEnProyecto(Proyecto $proyecto, string $email): User
    {
        $usuario = $this->usuario('residente', $email);
        $unidad = $this->unidad($proyecto);
        $this->vincular($unidad, $usuario, 'residente');

        return $usuario;
    }

    private function vincular(UnidadPrincipal $unidad, User $usuario, string $tipo): void
    {
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $usuario->getKey(),
            'tipo_vinculo' => $tipo,
            'fecha_inicio' => self::FECHA,
            'es_actual' => true,
        ]);
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
