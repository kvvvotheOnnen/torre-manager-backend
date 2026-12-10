<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\HistorialCambioUnidadResidente;
use App\Models\Paquete;
use App\Models\Proyecto;
use App\Models\Reserva;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\Auth\Domain\Entities\Rol;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class CambioUnidadResidenteTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lista_ocupantes_y_unidades_del_proyecto(): void
    {
        [$proyecto, $unidadA, $unidadB] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $propietario = $this->usuarioEnUnidad($unidadA, TipoVinculo::Propietario);
        $residente = $this->usuarioEnUnidad($unidadA, TipoVinculo::Residente);

        [$proyectoAjeno, $unidadAjena] = $this->estructura('Proyecto Ajeno');
        $residenteAjeno = $this->usuarioEnUnidad($unidadAjena, TipoVinculo::Residente);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/cambio-unidad/ocupantes', $this->headers($proyecto))
            ->assertOk()
            ->assertJsonCount(1, 'ocupantes')
            ->assertJsonPath('ocupantes.0.usuario_id', (string) $residente->getKey())
            ->assertJsonPath('ocupantes.0.usuario_nombre', $residente->nombre)
            ->assertJsonPath('ocupantes.0.usuario_rut', $residente->rut)
            ->assertJsonPath('ocupantes.0.unidad_principal_id', (string) $unidadA->getKey())
            ->assertJsonPath('ocupantes.0.tipo_vinculo', TipoVinculo::Residente->value)
            ->assertJsonMissing(['usuario_id' => (string) $residenteAjeno->getKey()]);

        $unidades = collect(
            $this->getJson('/api/admin/cambio-unidad/unidades', $this->headers($proyecto))
                ->assertOk()
                ->json('unidades'),
        )->keyBy('identificador');

        $this->assertCount(2, $unidades);
        $this->assertFalse($unidades[$unidadA->identificador]['disponible']);
        $this->assertSame((string) $propietario->getKey(), $unidades[$unidadA->identificador]['propietario']['usuario_id']);
        $this->assertSame((string) $residente->getKey(), $unidades[$unidadA->identificador]['ocupantes'][0]['usuario_id']);
        $this->assertTrue($unidades[$unidadB->identificador]['disponible']);
        $this->assertNull($unidades[$unidadB->identificador]['propietario']);
        $this->assertSame([], $unidades[$unidadB->identificador]['ocupantes']);

        $this->getJson(
            '/api/admin/cambio-unidad/ocupantes?busqueda='.urlencode($residente->nombre),
            $this->headers($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(1, 'ocupantes');

        $this->getJson(
            '/api/admin/cambio-unidad/ocupantes?busqueda=no-existe',
            $this->headers($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(0, 'ocupantes');

        $this->getJson(
            '/api/admin/cambio-unidad/unidades?busqueda='.urlencode($unidadA->identificador),
            $this->headers($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(1, 'unidades');
    }

    public function test_admin_mueve_un_ocupante_y_conserva_historial_membresia_y_usuario(): void
    {
        [$proyecto, $origen, $destino] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($origen, TipoVinculo::Residente);
        $vinculo = $this->vinculoDe($origen, $residente);
        $origen->update(['residente_id' => $residente->getKey()]);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/vinculos/{$vinculo->getKey()}/mover",
            ['unidad_principal_id' => $destino->getKey()],
            $this->headers($proyecto),
        )
            ->assertOk()
            ->assertJsonPath('vinculo.unidad_principal_id', (string) $destino->getKey())
            ->assertJsonPath('vinculo.usuario_id', (string) $residente->getKey())
            ->assertJsonPath('vinculo.tipo_vinculo', TipoVinculo::Residente->value)
            ->assertJsonPath('vinculo.es_actual', true);

        $vinculo->refresh();

        $this->assertFalse($vinculo->es_actual);
        $this->assertSame(now()->toDateString(), $vinculo->fecha_fin?->toDateString());

        $this->assertDatabaseHas('unidad_usuario', [
            'unidad_principal_id' => $destino->getKey(),
            'usuario_id' => $residente->getKey(),
            'tipo_vinculo' => TipoVinculo::Residente->value,
            'es_actual' => true,
        ]);
        $this->assertDatabaseHas('unidades_principales', [
            'id' => $origen->getKey(),
            'residente_id' => null,
        ]);
        $this->assertDatabaseHas('unidades_principales', [
            'id' => $destino->getKey(),
            'residente_id' => $residente->getKey(),
        ]);
        $this->assertDatabaseHas('usuarios', ['id' => $residente->getKey()]);
        $this->assertDatabaseHas('proyecto_usuario', [
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $residente->getKey(),
            'estado' => 'activo',
        ]);
        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $residente->getKey(),
            'titulo' => 'Acceso cerrado',
        ]);
        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $residente->getKey(),
            'titulo' => 'Nuevo acceso asignado',
        ]);
    }

    public function test_no_permite_mover_a_una_unidad_con_ocupantes(): void
    {
        [$proyecto, $origen, $destino] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($origen, TipoVinculo::Residente);
        $this->usuarioEnUnidad($destino, TipoVinculo::Arrendatario);
        $vinculo = $this->vinculoDe($origen, $residente);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/vinculos/{$vinculo->getKey()}/mover",
            ['unidad_principal_id' => $destino->getKey()],
            $this->headers($proyecto),
        )->assertStatus(409);

        $this->assertTrue($vinculo->refresh()->es_actual);
        $this->assertDatabaseMissing('unidad_usuario', [
            'unidad_principal_id' => $destino->getKey(),
            'usuario_id' => $residente->getKey(),
        ]);
    }

    public function test_no_permite_mover_un_vinculo_de_propietario(): void
    {
        [$proyecto, $origen, $destino] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $propietario = $this->usuarioEnUnidad($origen, TipoVinculo::Propietario);
        $vinculo = $this->vinculoDe($origen, $propietario);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/vinculos/{$vinculo->getKey()}/mover",
            ['unidad_principal_id' => $destino->getKey()],
            $this->headers($proyecto),
        )
            ->assertStatus(422)
            ->assertJsonPath('message', 'Solo se pueden mover vínculos de ocupación.');

        $this->assertTrue($vinculo->refresh()->es_actual);
    }

    public function test_resincroniza_el_legacy_al_mover_uno_de_varios_ocupantes(): void
    {
        [$proyecto, $origen, $destino] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($origen, TipoVinculo::Residente);
        $familiar = $this->usuarioEnUnidad($origen, TipoVinculo::Familiar);
        $vinculo = $this->vinculoDe($origen, $residente);
        $origen->update(['residente_id' => $residente->getKey()]);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/vinculos/{$vinculo->getKey()}/mover",
            ['unidad_principal_id' => $destino->getKey()],
            $this->headers($proyecto),
        )->assertOk();

        $this->assertDatabaseHas('unidades_principales', [
            'id' => $origen->getKey(),
            'residente_id' => $familiar->getKey(),
        ]);
    }

    public function test_liberar_unidad_cierra_solo_ocupaciones_y_mantiene_propietario_y_usuarios(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $propietario = $this->usuarioEnUnidad($unidad, TipoVinculo::Propietario);
        $residente = $this->usuarioEnUnidad($unidad, TipoVinculo::Residente);
        $familiar = $this->usuarioEnUnidad($unidad, TipoVinculo::Familiar);
        $unidad->update(['residente_id' => $residente->getKey()]);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/unidades/{$unidad->getKey()}/liberar",
            [],
            $this->headers($proyecto),
        )
            ->assertOk()
            ->assertJsonPath('liberados', 2);

        $this->assertDatabaseHas('unidad_usuario', [
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'tipo_vinculo' => TipoVinculo::Propietario->value,
            'es_actual' => true,
        ]);
        $this->assertDatabaseMissing('unidad_usuario', [
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $residente->getKey(),
            'es_actual' => true,
        ]);
        $this->assertDatabaseMissing('unidad_usuario', [
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $familiar->getKey(),
            'es_actual' => true,
        ]);
        $this->assertDatabaseHas('usuarios', ['id' => $residente->getKey()]);
        $this->assertDatabaseHas('usuarios', ['id' => $familiar->getKey()]);
        // Sin vínculos vigentes en el proyecto, los ocupantes liberados pierden el acceso.
        foreach ([$residente, $familiar] as $liberado) {
            $this->assertDatabaseMissing('proyecto_usuario', [
                'proyecto_id' => $proyecto->getKey(),
                'usuario_id' => $liberado->getKey(),
                'estado' => 'activo',
            ]);
        }
        $this->assertDatabaseMissing('proyecto_usuario', [
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $propietario->getKey(),
            'estado' => 'inactivo',
        ]);
        $this->assertDatabaseHas('unidades_principales', [
            'id' => $unidad->getKey(),
            'residente_id' => null,
        ]);
    }

    public function test_rechaza_operaciones_sobre_unidades_de_otro_proyecto(): void
    {
        [$proyecto] = $this->estructura();
        [$proyectoAjeno, $unidadAjena] = $this->estructura('Proyecto Ajeno');
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($unidadAjena, TipoVinculo::Residente);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/unidades/{$unidadAjena->getKey()}/liberar",
            [],
            $this->headers($proyecto),
        )->assertNotFound();

        $vinculoAjeno = $this->vinculoDe($unidadAjena, $residente);

        $this->postJson(
            "/api/admin/cambio-unidad/vinculos/{$vinculoAjeno->getKey()}/mover",
            ['unidad_principal_id' => $unidadAjena->getKey()],
            $this->headers($proyecto),
        )->assertNotFound();
    }

    public function test_mover_registra_historial_con_actor_y_detalle(): void
    {
        [$proyecto, $origen, $destino] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($origen, TipoVinculo::Residente);
        $vinculo = $this->vinculoDe($origen, $residente);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/vinculos/{$vinculo->getKey()}/mover",
            ['unidad_principal_id' => $destino->getKey()],
            $this->headers($proyecto),
        )->assertOk();

        $historial = HistorialCambioUnidadResidente::query()->firstOrFail();

        $this->assertSame($proyecto->getKey(), $historial->proyecto_id);
        $this->assertSame($admin->getKey(), $historial->usuario_id);
        $this->assertSame('mover', $historial->tipo);
        $this->assertStringContainsString($residente->nombre, $historial->resumen);
        $this->assertSame(
            (string) $residente->getKey(),
            $historial->datos['residente']['usuario_id'],
        );
        $this->assertSame(
            (string) $origen->getKey(),
            $historial->datos['origen']['unidad_principal_id'],
        );
        $this->assertSame(
            (string) $destino->getKey(),
            $historial->datos['destino']['unidad_principal_id'],
        );

        $this->getJson(
            '/api/admin/cambio-unidad/historial',
            $this->headers($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(1, 'cambios')
            ->assertJsonPath('cambios.0.usuario', $admin->nombre)
            ->assertJsonPath('cambios.0.tipo', 'mover')
            ->assertJsonPath('cambios.0.datos.residente.usuario_id', (string) $residente->getKey());
    }

    public function test_liberar_registra_historial_con_los_ocupantes(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($unidad, TipoVinculo::Residente);
        $familiar = $this->usuarioEnUnidad($unidad, TipoVinculo::Familiar);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/unidades/{$unidad->getKey()}/liberar",
            [],
            $this->headers($proyecto),
        )->assertOk();

        $historial = HistorialCambioUnidadResidente::query()->firstOrFail();

        $this->assertSame('liberar', $historial->tipo);
        $this->assertSame($admin->getKey(), $historial->usuario_id);
        $this->assertCount(2, $historial->datos['ocupantes']);
        $this->assertSame(
            (string) $unidad->getKey(),
            $historial->datos['unidad']['unidad_principal_id'],
        );
        $this->assertSame(
            [$residente->getKey(), $familiar->getKey()],
            array_map(
                static fn (array $ocupante): int => (int) $ocupante['usuario_id'],
                $historial->datos['ocupantes'],
            ),
        );

        $this->getJson(
            '/api/admin/cambio-unidad/historial?tipo=liberar',
            $this->headers($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(1, 'cambios')
            ->assertJsonPath('cambios.0.tipo', 'liberar')
            ->assertJsonCount(2, 'cambios.0.datos.ocupantes');
    }

    public function test_historial_limita_a_100_registros_y_aisla_por_proyecto(): void
    {
        [$proyecto] = $this->estructura();
        [$proyectoAjeno] = $this->estructura('Proyecto Ajeno');
        $admin = $this->adminDe($proyecto);

        for ($i = 0; $i < 101; $i++) {
            HistorialCambioUnidadResidente::query()->create([
                'proyecto_id' => $proyecto->getKey(),
                'usuario_id' => $admin->getKey(),
                'tipo' => 'mover',
                'resumen' => 'Cambio '.$i,
                'datos' => [],
            ]);
        }

        HistorialCambioUnidadResidente::query()->create([
            'proyecto_id' => $proyectoAjeno->getKey(),
            'usuario_id' => $admin->getKey(),
            'tipo' => 'liberar',
            'resumen' => 'Cambio ajeno',
            'datos' => [],
        ]);

        Sanctum::actingAs($admin);

        $this->getJson(
            '/api/admin/cambio-unidad/historial',
            $this->headers($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(100, 'cambios')
            ->assertJsonMissing(['resumen' => 'Cambio ajeno']);

        $this->getJson(
            '/api/admin/cambio-unidad/historial?tipo=liberar',
            $this->headers($proyecto),
        )
            ->assertOk()
            ->assertJsonCount(0, 'cambios');
    }

    public function test_operacion_fallida_no_registra_historial(): void
    {
        [$proyecto, $origen, $destino] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($origen, TipoVinculo::Residente);
        $this->usuarioEnUnidad($destino, TipoVinculo::Arrendatario);
        $vinculo = $this->vinculoDe($origen, $residente);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/vinculos/{$vinculo->getKey()}/mover",
            ['unidad_principal_id' => $destino->getKey()],
            $this->headers($proyecto),
        )->assertStatus(409);

        $this->assertDatabaseCount('historial_cambios_unidad_residente', 0);
    }

    public function test_mover_reasigna_reservas_futuras_y_paquetes_pendientes(): void
    {
        [$proyecto, $origen, $destino] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($origen, TipoVinculo::Residente);
        $otroResidente = $this->usuarioEnUnidad($origen, TipoVinculo::Familiar);
        $vinculo = $this->vinculoDe($origen, $residente);

        $reservaFutura = Reserva::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $origen->getKey(),
            'usuario_id' => $residente->getKey(),
            'fecha' => now()->addDays(2)->format('Y-m-d'),
            'estado' => EstadoReserva::Aprobada->value,
        ]);
        $reservaHoy = Reserva::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $origen->getKey(),
            'usuario_id' => $residente->getKey(),
            'fecha' => now()->toDateString(),
            'estado' => EstadoReserva::Pendiente->value,
        ]);
        $reservaAjena = Reserva::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $origen->getKey(),
            'usuario_id' => $otroResidente->getKey(),
            'fecha' => now()->addDays(3)->format('Y-m-d'),
            'estado' => EstadoReserva::Pendiente->value,
        ]);

        $paquetePendiente = Paquete::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $origen->getKey(),
            'residente_id' => $residente->getKey(),
            'estado' => 'pendiente',
        ]);
        $paqueteRetirado = Paquete::factory()->retirado()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $origen->getKey(),
            'residente_id' => $residente->getKey(),
        ]);
        $paqueteAjeno = Paquete::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $origen->getKey(),
            'residente_id' => $otroResidente->getKey(),
            'estado' => 'pendiente',
        ]);

        Sanctum::actingAs($admin);

        $this->postJson(
            "/api/admin/cambio-unidad/vinculos/{$vinculo->getKey()}/mover",
            ['unidad_principal_id' => $destino->getKey()],
            $this->headers($proyecto),
        )->assertOk();

        $this->assertDatabaseHas('reservas', [
            'id' => $reservaFutura->getKey(),
            'unidad_principal_id' => $destino->getKey(),
            'estado' => EstadoReserva::Aprobada->value,
        ]);
        $this->assertDatabaseHas('reservas', [
            'id' => $reservaHoy->getKey(),
            'unidad_principal_id' => $origen->getKey(),
        ]);
        $this->assertDatabaseHas('reservas', [
            'id' => $reservaAjena->getKey(),
            'unidad_principal_id' => $origen->getKey(),
        ]);
        $this->assertDatabaseHas('paquetes', [
            'id' => $paquetePendiente->getKey(),
            'unidad_principal_id' => $destino->getKey(),
        ]);
        $this->assertDatabaseHas('paquetes', [
            'id' => $paqueteRetirado->getKey(),
            'unidad_principal_id' => $origen->getKey(),
        ]);
        $this->assertDatabaseHas('paquetes', [
            'id' => $paqueteAjeno->getKey(),
            'unidad_principal_id' => $origen->getKey(),
        ]);

        $historial = HistorialCambioUnidadResidente::query()->firstOrFail();

        $this->assertSame(1, $historial->datos['reasignaciones']['reservas']['cantidad']);
        $this->assertSame(1, $historial->datos['reasignaciones']['paquetes']['cantidad']);
        $this->assertContains(
            (string) $reservaFutura->getKey(),
            $historial->datos['reasignaciones']['reservas']['ids'],
        );
        $this->assertContains(
            (string) $paquetePendiente->getKey(),
            $historial->datos['reasignaciones']['paquetes']['ids'],
        );
    }

    public function test_modulo_deshabilitado_bloquea_los_endpoints(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['cambio_unidad_residente']]);
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($unidad, TipoVinculo::Residente);
        $vinculo = $this->vinculoDe($unidad, $residente);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/cambio-unidad/ocupantes', $this->headers($proyecto))
            ->assertForbidden();

        $this->getJson('/api/admin/cambio-unidad/historial', $this->headers($proyecto))
            ->assertForbidden();

        $this->postJson(
            "/api/admin/cambio-unidad/vinculos/{$vinculo->getKey()}/mover",
            ['unidad_principal_id' => $unidad->getKey()],
            $this->headers($proyecto),
        )->assertForbidden();
    }

    public function test_conserje_no_puede_acceder_al_modulo(): void
    {
        [$proyecto] = $this->estructura();
        $conserje = User::factory()->create(['rol' => Rol::Conserje->value]);
        $conserje->proyectos()->attach($proyecto, ['rol' => Rol::Conserje->value, 'estado' => 'activo']);

        Sanctum::actingAs($conserje);

        $this->getJson('/api/admin/cambio-unidad/ocupantes', $this->headers($proyecto))
            ->assertForbidden();

        $this->getJson('/api/admin/cambio-unidad/historial', $this->headers($proyecto))
            ->assertForbidden();
    }

    public function test_cerrar_un_vinculo_resincroniza_el_legacy_restante(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $admin = $this->adminDe($proyecto);
        $residente = $this->usuarioEnUnidad($unidad, TipoVinculo::Residente);
        $familiar = $this->usuarioEnUnidad($unidad, TipoVinculo::Familiar);
        $vinculo = $this->vinculoDe($unidad, $residente);
        $unidad->update(['residente_id' => $residente->getKey()]);

        Sanctum::actingAs($admin);

        $this->deleteJson(
            "/api/admin/vinculos/{$vinculo->getKey()}",
            ['fecha_fin' => now()->toDateString()],
            $this->headers($proyecto),
        )->assertOk();

        $this->assertDatabaseHas('unidades_principales', [
            'id' => $unidad->getKey(),
            'residente_id' => $familiar->getKey(),
        ]);
    }

    /** @return array{0: Proyecto, 1: UnidadPrincipal, 2: UnidadPrincipal} */
    private function estructura(string $nombre = 'Proyecto'): array
    {
        $proyecto = Proyecto::factory()->create(['nombre' => $nombre]);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create([
            'nombre' => 'Edificio '.$nombre,
        ]);

        $unidadA = UnidadPrincipal::factory()->for($agrupacion)->create([
            'identificador' => $nombre.'-101',
        ]);
        $unidadB = UnidadPrincipal::factory()->for($agrupacion)->create([
            'identificador' => $nombre.'-102',
        ]);

        return [$proyecto, $unidadA, $unidadB];
    }

    private function adminDe(Proyecto $proyecto): User
    {
        $admin = User::factory()->administrador()->create();
        $admin->proyectos()->attach($proyecto, [
            'rol' => Rol::Administrador->value,
            'estado' => 'activo',
        ]);

        return $admin;
    }

    private function usuarioEnUnidad(UnidadPrincipal $unidad, TipoVinculo $tipo): User
    {
        $rol = $tipo === TipoVinculo::Propietario
            ? Rol::Propietario->value
            : Rol::Residente->value;

        $usuario = User::factory()->create(['rol' => $rol]);
        $this->crearVinculo($unidad, $usuario, $tipo);

        $proyectoId = (string) $unidad->agrupacion?->proyecto_id;

        if ($proyectoId !== '') {
            $usuario->proyectos()->syncWithoutDetaching([
                $proyectoId => ['rol' => $rol, 'estado' => 'activo'],
            ]);
        }

        return $usuario;
    }

    private function crearVinculo(
        UnidadPrincipal $unidad,
        User $usuario,
        TipoVinculo $tipo,
    ): UnidadUsuario {
        return UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $usuario->getKey(),
            'tipo_vinculo' => $tipo->value,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'es_actual' => true,
        ]);
    }

    private function vinculoDe(UnidadPrincipal $unidad, User $usuario): UnidadUsuario
    {
        return UnidadUsuario::query()
            ->where('unidad_principal_id', $unidad->getKey())
            ->where('usuario_id', $usuario->getKey())
            ->where('es_actual', true)
            ->firstOrFail();
    }

    /** @return array<string, string> */
    private function headers(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
