<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\InstalacionExtra;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ReservasBloqueosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00:00', 'America/Santiago'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_administrador_bloquea_dia_y_el_residente_no_ve_el_motivo(): void
    {
        [$proyecto, , $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $headers = $this->cabecera($proyecto);

        Sanctum::actingAs($admin);
        $this->postJson('/api/reservas/bloqueos', [
            'instalacion_extra_id' => $espacio->getKey(),
            'fecha' => '2026-12-20',
            'motivo' => 'Mantenimiento del quincho',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('bloqueo.motivo', 'Mantenimiento del quincho')
            ->assertJsonPath('bloqueo.activo', true);

        Sanctum::actingAs($propietario);
        $response = $this->getJson(
            "/api/reservas/espacios/{$espacio->getKey()}/calendario?anio=2026&mes=12",
            $headers,
        )->assertOk();

        $dias = collect($response->json('dias'))->keyBy('fecha');
        $this->assertSame('bloqueado', $dias['2026-12-20']['estado']);
        $this->assertSame('No disponible', $dias['2026-12-20']['estado_etiqueta']);
        $this->assertNull($dias['2026-12-20']['bloqueo']);

        Sanctum::actingAs($admin);
        $response = $this->getJson(
            "/api/reservas/espacios/{$espacio->getKey()}/calendario?anio=2026&mes=12",
            $headers,
        )->assertOk();

        $dias = collect($response->json('dias'))->keyBy('fecha');
        $this->assertSame(
            'Mantenimiento del quincho',
            $dias['2026-12-20']['bloqueo']['motivo'],
        );
    }

    public function test_residente_no_puede_bloquear_ni_reservar_pero_conserje_si_puede(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $conserje = $this->usuarioConRol('conserje', $proyecto);
        $headers = $this->cabecera($proyecto);

        Sanctum::actingAs($admin);
        $this->postJson('/api/reservas/bloqueos', [
            'instalacion_extra_id' => $espacio->getKey(),
            'fecha' => '2026-12-20',
            'motivo' => 'Uso interno',
        ], $headers)->assertCreated();

        Sanctum::actingAs($propietario);
        $this->postJson('/api/reservas/bloqueos', [
            'instalacion_extra_id' => $espacio->getKey(),
            'fecha' => '2026-12-21',
            'motivo' => 'Intento de residente',
        ], $headers)->assertForbidden();

        $this->postJson('/api/reservas', $this->payload($espacio, $unidad, '2026-12-20'), $headers)
            ->assertStatus(409);

        Sanctum::actingAs($conserje);
        $bloqueoConserje = $this->postJson('/api/reservas/bloqueos', [
            'instalacion_extra_id' => $espacio->getKey(),
            'fecha' => '2026-12-22',
            'motivo' => 'Bloqueo de conserje',
        ], $headers)->assertCreated()->json('bloqueo.id');

        $this->getJson('/api/reservas/bloqueos', $headers)
            ->assertOk()
            ->assertJsonCount(2, 'bloqueos');

        $this->postJson("/api/reservas/bloqueos/{$bloqueoConserje}/desbloquear", [], $headers)
            ->assertOk()
            ->assertJsonPath('bloqueo.activo', false)
            ->assertJsonPath('bloqueo.motivo', 'Bloqueo de conserje');
    }

    public function test_no_permite_bloquear_dia_ocupado_ni_duplicado(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $headers = $this->cabecera($proyecto);

        Sanctum::actingAs($propietario);
        $this->postJson('/api/reservas', $this->payload($espacio, $unidad, '2026-12-20'), $headers)
            ->assertCreated();

        Sanctum::actingAs($admin);
        $this->postJson('/api/reservas/bloqueos', [
            'instalacion_extra_id' => $espacio->getKey(),
            'fecha' => '2026-12-20',
            'motivo' => 'No debe poder bloquearse',
        ], $headers)->assertStatus(409);

        $this->postJson('/api/reservas/bloqueos', [
            'instalacion_extra_id' => $espacio->getKey(),
            'fecha' => '2026-12-21',
            'motivo' => 'Primer bloqueo',
        ], $headers)->assertCreated();

        $this->postJson('/api/reservas/bloqueos', [
            'instalacion_extra_id' => $espacio->getKey(),
            'fecha' => '2026-12-21',
            'motivo' => 'Segundo bloqueo',
        ], $headers)->assertStatus(422);
    }

    public function test_desbloqueo_libera_el_dia_y_conserva_el_historial(): void
    {
        [$proyecto, , $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $headers = $this->cabecera($proyecto);

        Sanctum::actingAs($admin);
        $bloqueoId = $this->postJson('/api/reservas/bloqueos', [
            'instalacion_extra_id' => $espacio->getKey(),
            'fecha' => '2026-12-20',
            'motivo' => 'Mantenimiento',
        ], $headers)->assertCreated()->json('bloqueo.id');

        $this->postJson("/api/reservas/bloqueos/{$bloqueoId}/desbloquear", [], $headers)
            ->assertOk()
            ->assertJsonPath('bloqueo.activo', false)
            ->assertJsonPath('bloqueo.motivo', 'Mantenimiento')
            ->assertJsonPath('bloqueo.desbloqueado_por_nombre', $admin->nombre);

        Sanctum::actingAs($propietario);
        $response = $this->getJson(
            "/api/reservas/espacios/{$espacio->getKey()}/calendario?anio=2026&mes=12",
            $headers,
        )->assertOk();

        $dias = collect($response->json('dias'))->keyBy('fecha');
        $this->assertSame('disponible', $dias['2026-12-20']['estado']);

        Sanctum::actingAs($admin);
        $this->getJson('/api/reservas/bloqueos', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'bloqueos')
            ->assertJsonPath('bloqueos.0.activo', false)
            ->assertJsonPath('bloqueos.0.motivo', 'Mantenimiento');
    }

    public function test_no_permite_bloquear_fechas_pasadas(): void
    {
        [$proyecto, , , $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);

        Sanctum::actingAs($admin);
        $this->postJson('/api/reservas/bloqueos', [
            'instalacion_extra_id' => $espacio->getKey(),
            'fecha' => '2026-12-09',
            'motivo' => 'Ayer',
        ], $this->cabecera($proyecto))->assertStatus(422);
    }

    /** @return array{0: Proyecto, 1: UnidadPrincipal, 2: User, 3: InstalacionExtra} */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create([
            'modulos' => ['infraestructura', 'instalaciones_extra'],
        ]);
        $agrupacion = Agrupacion::factory()->create(['proyecto_id' => $proyecto->getKey()]);
        $unidad = UnidadPrincipal::factory()->create(['agrupacion_id' => $agrupacion->getKey()]);
        $propietario = $this->usuarioConRol('propietario', $proyecto);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'tipo_vinculo' => 'propietario',
            'fecha_inicio' => now()->subYear()->toDateString(),
            'es_actual' => true,
        ]);
        $espacio = InstalacionExtra::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'nombre' => 'Quincho',
            'capacidad' => 20,
            'precio_referencia' => 25000,
            'reservable' => true,
            'requiere_aprobacion' => true,
            'dias_anticipacion' => 30,
        ]);

        return [$proyecto, $unidad, $propietario, $espacio];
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

    /** @param array<string, mixed> $cambios */
    private function payload(
        InstalacionExtra $espacio,
        UnidadPrincipal $unidad,
        string $fecha,
        array $cambios = [],
    ): array {
        return $cambios + [
            'instalacion_extra_id' => $espacio->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'fecha' => $fecha,
            'cantidad_personas' => 4,
            'motivo' => 'Cumpleaños familiar en el quincho.',
            'nombre_responsable' => 'Martín Pérez',
            'acepta_terminos' => true,
        ];
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
