<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\Comunicado;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ComunicadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_publica_noticia_y_alerta_generando_notificaciones(): void
    {
        [$proyecto, , $propietario, $residente, $admin] = $this->estructura();
        Sanctum::actingAs($admin);
        $headers = $this->headers($proyecto);

        $this->postJson('/api/admin/comunicados', [
            'tipo' => 'noticia',
            'titulo' => 'Citación a asamblea ordinaria',
            'mensaje' => 'La asamblea se realizará el sábado a las 10:30 hrs.',
            'categoria' => 'comunidad',
            'destinatarios' => 'toda_la_comunidad',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('comunicado.tipo', 'noticia')
            ->assertJsonPath('comunicado.estado', 'publicada')
            ->assertJsonPath('comunicado.requiere_confirmacion', true)
            ->assertJsonPath('comunicado.metricas.total_unidades', 1);

        $this->postJson('/api/admin/comunicados', [
            'tipo' => 'alerta',
            'titulo' => 'Corte de agua por reparación de matriz',
            'mensaje' => 'El suministro se restablecerá a las 18:00 hrs.',
            'categoria' => 'mantenimiento',
            'destinatarios' => 'toda_la_comunidad',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('comunicado.tipo', 'alerta')
            ->assertJsonPath('comunicado.estado', 'activa')
            ->assertJsonPath('comunicado.requiere_confirmacion', false);

        $this->assertDatabaseHas('comunicados', [
            'proyecto_id' => $proyecto->getKey(),
            'tipo' => 'noticia',
            'titulo' => 'Citación a asamblea ordinaria',
            'autor_id' => $admin->getKey(),
        ]);

        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $propietario->getKey(),
            'tipo' => 'alertas_noticias',
            'titulo' => 'Nueva noticia: Citación a asamblea ordinaria',
        ]);
        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $residente->getKey(),
            'tipo' => 'alertas_noticias',
            'titulo' => 'Nueva alerta: Corte de agua por reparación de matriz',
        ]);
        $this->assertDatabaseMissing('notificaciones', [
            'usuario_id' => $admin->getKey(),
            'tipo' => 'alertas_noticias',
        ]);
    }

    public function test_valida_permisos_y_campos_obligatorios(): void
    {
        [$proyecto, , $propietario, , $admin] = $this->estructura();
        $headers = $this->headers($proyecto);

        Sanctum::actingAs($propietario);
        $this->postJson('/api/admin/comunicados', [
            'tipo' => 'noticia',
            'titulo' => 'No debería publicarse',
            'mensaje' => 'Sin capacidad de publicación.',
            'categoria' => 'comunidad',
            'destinatarios' => 'toda_la_comunidad',
        ], $headers)->assertForbidden();

        Sanctum::actingAs($admin);
        $this->postJson('/api/admin/comunicados', [
            'tipo' => 'noticia',
            'titulo' => '',
            'mensaje' => '',
            'categoria' => 'comunidad',
            'destinatarios' => 'toda_la_comunidad',
        ], $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['titulo', 'mensaje']);
    }

    public function test_residente_solo_ve_publicaciones_de_su_audiencia(): void
    {
        [$proyecto, , $propietario, $residente, $admin] = $this->estructura();
        $otroProyecto = Proyecto::factory()->create(['modulos' => ['infraestructura', 'alertas_noticias']]);
        $ajeno = $this->usuarioConRol('residente', $otroProyecto);

        $this->crearComunicado($proyecto, $admin, ['titulo' => 'Toda la comunidad']);
        $this->crearComunicado($proyecto, $admin, ['titulo' => 'Solo propietarios', 'destinatarios' => 'propietarios']);
        $this->crearComunicado($proyecto, $admin, ['titulo' => 'Solo residentes', 'destinatarios' => 'residentes']);
        $this->crearComunicado($proyecto, $admin, [
            'tipo' => 'alerta',
            'titulo' => 'Alerta general',
            'estado' => 'activa',
            'requiere_confirmacion' => false,
        ]);
        $this->crearComunicado($otroProyecto, $ajeno, ['titulo' => 'Noticia de otro proyecto']);

        $headers = $this->headers($proyecto);

        Sanctum::actingAs($propietario);
        $this->getJson('/api/comunicados/noticias', $headers)
            ->assertOk()
            ->assertJsonCount(2, 'noticias')
            ->assertJsonPath('noticias.0.titulo', 'Solo propietarios')
            ->assertJsonPath('noticias.1.titulo', 'Toda la comunidad')
            ->assertJsonPath('noticias.0.metricas', null);

        Sanctum::actingAs($residente);
        $this->getJson('/api/comunicados/noticias', $headers)
            ->assertOk()
            ->assertJsonCount(2, 'noticias')
            ->assertJsonPath('noticias.0.titulo', 'Solo residentes')
            ->assertJsonPath('noticias.1.titulo', 'Toda la comunidad');

        $this->getJson('/api/comunicados/activos', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'alertas')
            ->assertJsonPath('alertas.0.titulo', 'Alerta general');

        Sanctum::actingAs($admin);
        $this->getJson('/api/comunicados/noticias', $headers)
            ->assertOk()
            ->assertJsonCount(3, 'noticias')
            ->assertJsonMissing(['titulo' => 'Noticia de otro proyecto']);
    }

    public function test_listar_noticias_registra_lectura_automatica_y_oculta_metricas_a_residentes(): void
    {
        [$proyecto, $unidad, $propietario, $residente, $admin] = $this->estructura();
        $noticia = $this->crearComunicado($proyecto, $admin, ['titulo' => 'Mantención preventiva']);
        $headers = $this->headers($proyecto);

        Sanctum::actingAs($propietario);
        $this->getJson('/api/comunicados/noticias', $headers)
            ->assertOk()
            ->assertJsonPath('noticias.0.metricas', null);

        $this->assertDatabaseHas('comunicado_lecturas', [
            'comunicado_id' => $noticia->getKey(),
            'usuario_id' => $propietario->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
        ]);

        Sanctum::actingAs($residente);
        $this->getJson('/api/comunicados/noticias', $headers)->assertOk();

        $this->assertSame(1, \DB::table('comunicado_lecturas')
            ->where('comunicado_id', $noticia->getKey())
            ->count());

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/comunicados/historial', $headers)
            ->assertOk()
            ->assertJsonPath('comunicados.0.metricas.total_unidades', 1)
            ->assertJsonPath('comunicados.0.metricas.unidades_leidas', 1)
            ->assertJsonPath('comunicados.0.metricas.porcentaje', 100);
    }

    public function test_resuelve_alertas_y_no_permite_eliminarlas(): void
    {
        [$proyecto, , , , $admin] = $this->estructura();
        $alerta = $this->crearComunicado($proyecto, $admin, [
            'tipo' => 'alerta',
            'titulo' => 'Portón fuera de servicio',
            'estado' => 'activa',
            'requiere_confirmacion' => false,
        ]);
        $headers = $this->headers($proyecto);
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/comunicados/{$alerta->getKey()}/resolver", [], $headers)
            ->assertOk()
            ->assertJsonPath('comunicado.estado', 'resuelta')
            ->assertJsonPath('comunicado.puede_resolver', false);

        $this->getJson('/api/comunicados/activos', $headers)
            ->assertOk()
            ->assertJsonCount(0, 'alertas');

        $this->deleteJson("/api/admin/comunicados/{$alerta->getKey()}", [], $headers)
            ->assertForbidden();

        $this->patchJson("/api/admin/comunicados/{$alerta->getKey()}/resolver", [], $headers)
            ->assertForbidden();
    }

    public function test_elimina_noticia_y_su_adjunto(): void
    {
        Storage::fake('public');
        [$proyecto, , , , $admin] = $this->estructura();
        $headers = $this->headers($proyecto);
        Sanctum::actingAs($admin);

        $this->post('/api/admin/comunicados', [
            'tipo' => 'noticia',
            'titulo' => 'Citación con documento',
            'mensaje' => 'Se adjunta la citación oficial.',
            'categoria' => 'comunidad',
            'destinatarios' => 'toda_la_comunidad',
            'archivo' => UploadedFile::fake()->create('citacion.pdf', 100, 'application/pdf'),
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('comunicado.archivo_nombre', 'citacion.pdf');

        $noticia = Comunicado::query()->firstOrFail();
        $this->assertNotNull($noticia->archivo_ruta);
        Storage::disk('public')->assertExists($noticia->archivo_ruta);

        $this->deleteJson("/api/admin/comunicados/{$noticia->getKey()}", [], $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Comunicado eliminado.');

        $this->assertDatabaseMissing('comunicados', ['id' => $noticia->getKey()]);
        Storage::disk('public')->assertMissing($noticia->archivo_ruta);
    }

    public function test_exige_modulo_habilitado_y_aisla_por_proyecto(): void
    {
        [$proyecto, , $propietario] = $this->estructura();
        $sinModulo = Proyecto::factory()->create([
            'modulos' => ['infraestructura'],
            'modulos_deshabilitados' => ['alertas_noticias'],
        ]);
        $usuarioSinModulo = $this->usuarioConRol('residente', $sinModulo);

        Sanctum::actingAs($usuarioSinModulo);
        $this->getJson('/api/comunicados/activos', $this->headers($sinModulo))
            ->assertForbidden();

        Sanctum::actingAs($propietario);
        $this->getJson('/api/comunicados/activos', $this->headers($sinModulo))
            ->assertForbidden();

        $this->getJson('/api/comunicados/activos', $this->headers($proyecto))
            ->assertOk();
    }

    public function test_historial_muestra_estados_y_acciones_disponibles(): void
    {
        [$proyecto, , , , $admin] = $this->estructura();
        $this->crearComunicado($proyecto, $admin, ['titulo' => 'Noticia publicada']);
        $this->crearComunicado($proyecto, $admin, [
            'tipo' => 'alerta',
            'titulo' => 'Alerta pendiente',
            'estado' => 'activa',
            'requiere_confirmacion' => false,
        ]);
        $this->crearComunicado($proyecto, $admin, [
            'tipo' => 'alerta',
            'titulo' => 'Alerta resuelta',
            'estado' => 'resuelta',
            'requiere_confirmacion' => false,
        ]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/comunicados/historial', $this->headers($proyecto))
            ->assertOk()
            ->assertJsonCount(3, 'comunicados')
            ->assertJsonFragment(['titulo' => 'Noticia publicada', 'puede_eliminar' => true, 'puede_resolver' => false])
            ->assertJsonFragment(['titulo' => 'Alerta pendiente', 'puede_eliminar' => false, 'puede_resolver' => true])
            ->assertJsonFragment(['titulo' => 'Alerta resuelta', 'puede_eliminar' => false, 'puede_resolver' => false]);
    }

    /**
     * @return array{0: Proyecto, 1: UnidadPrincipal, 2: User, 3: User, 4: User}
     */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create([
            'modulos' => ['infraestructura', 'alertas_noticias'],
        ]);
        $agrupacion = Agrupacion::factory()->create(['proyecto_id' => $proyecto->getKey()]);
        $unidad = UnidadPrincipal::factory()->create(['agrupacion_id' => $agrupacion->getKey()]);
        $propietario = $this->usuarioConRol('propietario', $proyecto);
        $residente = $this->usuarioConRol('residente', $proyecto);
        $admin = $this->usuarioConRol('administrador', $proyecto);

        $this->vincular($unidad, $propietario, 'propietario');
        $this->vincular($unidad, $residente, 'arrendatario');

        return [$proyecto, $unidad, $propietario, $residente, $admin];
    }

    private function usuarioConRol(string $rol, Proyecto $proyecto): User
    {
        $usuario = User::factory()->create([
            'rol' => $rol,
            'proyecto_id' => $proyecto->getKey(),
        ]);
        $usuario->proyectos()->attach($proyecto, ['rol' => $rol, 'estado' => 'activo']);

        return $usuario;
    }

    private function vincular(UnidadPrincipal $unidad, User $usuario, string $tipo): void
    {
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $usuario->getKey(),
            'tipo_vinculo' => $tipo,
            'fecha_inicio' => now()->subYear()->format('Y-m-d'),
            'es_actual' => true,
        ]);
    }

    /** @param array<string, mixed> $cambios */
    private function crearComunicado(Proyecto $proyecto, User $autor, array $cambios = []): Comunicado
    {
        return Comunicado::query()->create($cambios + [
            'proyecto_id' => $proyecto->getKey(),
            'tipo' => 'noticia',
            'titulo' => 'Comunicado de prueba',
            'mensaje' => 'Mensaje de prueba para la comunidad.',
            'categoria' => 'comunidad',
            'destinatarios' => 'toda_la_comunidad',
            'estado' => 'publicada',
            'requiere_confirmacion' => true,
            'autor_id' => $autor->getKey(),
        ]);
    }

    /** @return array<string, string> */
    private function headers(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
