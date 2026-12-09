<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\InstalacionExtra;
use App\Models\Proyecto;
use App\Models\Reserva;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ReservasTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendario_marca_dias_y_oculta_datos_de_otros_residentes(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $otro = $this->usuarioConRol('residente', $proyecto);
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $fechaOcupada = now()->addDays(5)->format('Y-m-d');
        $fechaPropia = now()->addDays(6)->format('Y-m-d');

        $this->crearReserva($proyecto, $espacio, $otro, $fechaOcupada, EstadoReserva::Aprobada);
        $this->crearReserva($proyecto, $espacio, $propietario, $fechaPropia, EstadoReserva::Aprobada);

        Sanctum::actingAs($propietario);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];
        $mes = (int) now()->addDays(5)->format('n');
        $anio = (int) now()->addDays(5)->format('Y');

        $response = $this->getJson(
            "/api/reservas/espacios/{$espacio->getKey()}/calendario?anio={$anio}&mes={$mes}",
            $headers,
        )->assertOk();

        $dias = collect($response->json('dias'))->keyBy('fecha');
        $this->assertSame('ocupado', $dias[$fechaOcupada]['estado']);
        $this->assertNull($dias[$fechaOcupada]['reserva']);
        $this->assertSame('propio', $dias[$fechaPropia]['estado']);
        $this->assertSame('Tu reserva', $dias[$fechaPropia]['estado_etiqueta']);
        $this->assertSame($propietario->nombre, $dias[$fechaPropia]['reserva']['solicitante_nombre']);

        Sanctum::actingAs($admin);
        $response = $this->getJson(
            "/api/reservas/espacios/{$espacio->getKey()}/calendario?anio={$anio}&mes={$mes}",
            $headers,
        )->assertOk();

        $dias = collect($response->json('dias'))->keyBy('fecha');
        $this->assertSame($otro->nombre, $dias[$fechaOcupada]['reserva']['solicitante_nombre']);
    }

    public function test_calendario_bloquea_dias_pasados_y_permite_hoy_en_zona_chilena(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 23:30:00', 'America/Santiago'));

        try {
            [$proyecto, , $propietario, $espacio] = $this->estructura();
            Sanctum::actingAs($propietario);
            $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

            $response = $this->getJson(
                "/api/reservas/espacios/{$espacio->getKey()}/calendario?anio=2026&mes=12",
                $headers,
            )->assertOk();

            $dias = collect($response->json('dias'))->keyBy('fecha');
            $this->assertSame('pasado', $dias['2026-12-14']['estado']);
            $this->assertSame('No disponible', $dias['2026-12-14']['estado_etiqueta']);
            $this->assertSame('disponible', $dias['2026-12-15']['estado']);
            $this->assertSame('disponible', $dias['2026-12-16']['estado']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_no_permite_reservar_fechas_pasadas(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 23:30:00', 'America/Santiago'));

        try {
            [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
            Sanctum::actingAs($propietario);

            $this->postJson('/api/reservas', $this->payload(
                $espacio,
                $unidad,
                '2026-12-14',
            ), ['X-Proyecto-Id' => (string) $proyecto->getKey()])
                ->assertStatus(422);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_calendario_conserva_estado_de_reserva_historica(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 23:30:00', 'America/Santiago'));

        try {
            [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
            $this->crearReserva(
                $proyecto,
                $espacio,
                $propietario,
                '2026-12-14',
                EstadoReserva::Aprobada,
            );

            Sanctum::actingAs($propietario);
            $response = $this->getJson(
                "/api/reservas/espacios/{$espacio->getKey()}/calendario?anio=2026&mes=12",
                ['X-Proyecto-Id' => (string) $proyecto->getKey()],
            )->assertOk();

            $dias = collect($response->json('dias'))->keyBy('fecha');
            $this->assertSame('propio', $dias['2026-12-14']['estado']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_residente_solicita_reserva_con_terminos_y_capacidad_valida(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        Sanctum::actingAs($propietario);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

        $fecha = now()->addDays(3)->format('Y-m-d');

        $this->postJson('/api/reservas', $this->payload($espacio, $unidad, $fecha), $headers)
            ->assertCreated()
            ->assertJsonPath('reserva.estado', 'pendiente')
            ->assertJsonPath('reserva.solicitante_nombre', $propietario->nombre)
            ->assertJsonPath('reserva.puede_cancelar', true);

        $this->assertDatabaseHas('reservas', [
            'proyecto_id' => $proyecto->getKey(),
            'instalacion_extra_id' => $espacio->getKey(),
            'usuario_id' => $propietario->getKey(),
            'fecha' => $fecha.' 00:00:00',
            'estado' => 'pendiente',
            'acepta_terminos' => true,
        ]);

        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $admin->getKey(),
            'proyecto_id' => $proyecto->getKey(),
            'tipo' => 'reservas',
            'titulo' => 'Nueva solicitud de reserva',
        ]);

        $this->postJson('/api/reservas', $this->payload($espacio, $unidad, $fecha), $headers)
            ->assertStatus(409);
    }

    public function test_valida_capacidad_terminos_y_unidad_del_usuario(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $ajeno = $this->usuarioConRol('residente', $proyecto);
        Sanctum::actingAs($propietario);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];
        $fecha = now()->addDays(3)->format('Y-m-d');

        $this->postJson('/api/reservas', $this->payload($espacio, $unidad, $fecha, [
            'cantidad_personas' => $espacio->capacidad + 1,
        ]), $headers)->assertStatus(422);

        $this->postJson('/api/reservas', $this->payload($espacio, $unidad, $fecha, [
            'acepta_terminos' => false,
        ]), $headers)->assertStatus(422)->assertJsonValidationErrors('acepta_terminos');

        $otraUnidad = UnidadPrincipal::factory()->create();

        $this->postJson('/api/reservas', $this->payload($espacio, $otraUnidad, $fecha), $headers)
            ->assertForbidden();
    }

    public function test_administrador_aprueba_y_rechaza_con_motivo_notificando_al_residente(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];
        $fechaAprobada = now()->addDays(3)->format('Y-m-d');
        $fechaRechazada = now()->addDays(4)->format('Y-m-d');

        Sanctum::actingAs($propietario);
        $aprobada = $this->postJson('/api/reservas', $this->payload($espacio, $unidad, $fechaAprobada), $headers)
            ->assertCreated()->json('reserva.id');
        $rechazada = $this->postJson('/api/reservas', $this->payload($espacio, $unidad, $fechaRechazada), $headers)
            ->assertCreated()->json('reserva.id');

        Sanctum::actingAs($admin);
        $this->postJson("/api/reservas/{$aprobada}/aprobar", ['monto' => 30000], $headers)
            ->assertOk()
            ->assertJsonPath('reserva.estado', 'aprobada')
            ->assertJsonPath('reserva.monto', 30000)
            ->assertJsonPath('reserva.estado_pago', 'pendiente');

        $this->postJson("/api/reservas/{$rechazada}/rechazar", [
            'motivo' => 'El espacio está reservado para mantenimiento.',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('reserva.estado', 'rechazada')
            ->assertJsonPath('reserva.motivo_rechazo', 'El espacio está reservado para mantenimiento.');

        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $propietario->getKey(),
            'titulo' => 'Reserva aprobada',
        ]);
        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $propietario->getKey(),
            'titulo' => 'Reserva rechazada',
        ]);

        Sanctum::actingAs($propietario);
        $this->getJson('/api/reservas/mis-reservas', $headers)
            ->assertOk()
            ->assertJsonCount(2, 'reservas');

        $this->postJson("/api/reservas/{$aprobada}/aprobar", ['monto' => 0], $headers)->assertForbidden();
    }

    public function test_mis_reservas_ordena_por_creacion_mas_reciente(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];
        $base = [
            'proyecto_id' => $proyecto->getKey(),
            'instalacion_extra_id' => $espacio->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'estado' => EstadoReserva::Pendiente->value,
        ];

        $antigua = Reserva::factory()->create($base + [
            'fecha' => now()->addDays(3)->format('Y-m-d'),
            'created_at' => now()->subDays(2),
        ]);
        $media = Reserva::factory()->create($base + [
            'fecha' => now()->addDays(4)->format('Y-m-d'),
            'created_at' => now()->subDay(),
        ]);
        $reciente = Reserva::factory()->create($base + [
            'fecha' => now()->addDays(2)->format('Y-m-d'),
            'created_at' => now()->subHour(),
        ]);

        Sanctum::actingAs($propietario);
        $response = $this->getJson('/api/reservas/mis-reservas', $headers)->assertOk();

        $this->assertSame(
            [(string) $reciente->getKey(), (string) $media->getKey(), (string) $antigua->getKey()],
            collect($response->json('reservas'))->pluck('id')->all(),
        );
    }

    public function test_residente_cancela_su_reserva_y_no_la_de_otro(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $otro = $this->usuarioConRol('residente', $proyecto);
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];
        $fecha = now()->addDays(3)->format('Y-m-d');

        Sanctum::actingAs($propietario);
        $id = $this->postJson('/api/reservas', $this->payload($espacio, $unidad, $fecha), $headers)
            ->assertCreated()->json('reserva.id');

        Sanctum::actingAs($otro);
        $this->postJson("/api/reservas/{$id}/cancelar", [], $headers)->assertForbidden();

        Sanctum::actingAs($propietario);
        $this->postJson("/api/reservas/{$id}/cancelar", [], $headers)
            ->assertOk()
            ->assertJsonPath('reserva.estado', 'cancelada')
            ->assertJsonPath('reserva.puede_cancelar', false);

        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $admin->getKey(),
            'titulo' => 'Reserva cancelada',
        ]);
    }

    public function test_exige_modulo_habilitado_y_aisla_por_proyecto(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $otroProyecto = Proyecto::factory()->create([
            'modulos_deshabilitados' => ['instalaciones_extra'],
        ]);
        $residenteOtro = $this->usuarioConRol('residente', $otroProyecto);

        Sanctum::actingAs($residenteOtro);
        $this->getJson('/api/reservas/espacios', [
            'X-Proyecto-Id' => (string) $otroProyecto->getKey(),
        ])->assertForbidden();

        Sanctum::actingAs($propietario);
        $this->getJson("/api/reservas/espacios/{$espacio->getKey()}/calendario?anio=2026&mes=12", [
            'X-Proyecto-Id' => (string) $otroProyecto->getKey(),
        ])->assertForbidden();
    }

    public function test_lista_espacios_unidades_y_terminos(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $noReservable = InstalacionExtra::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'nombre' => 'Piscina',
            'reservable' => false,
        ]);
        Sanctum::actingAs($propietario);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

        $this->getJson('/api/reservas/espacios', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'espacios')
            ->assertJsonPath('espacios.0.id', (string) $espacio->getKey())
            ->assertJsonMissing(['id' => (string) $noReservable->getKey()]);

        $this->getJson('/api/reservas/mis-unidades', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'unidades')
            ->assertJsonPath('unidades.0.id', (string) $unidad->getKey());

        $this->getJson('/api/reservas/terminos', $headers)
            ->assertOk()
            ->assertJsonPath('version', '2026-12-01')
            ->assertJsonStructure(['version', 'texto']);
    }

    public function test_reserva_queda_pendiente_aunque_el_espacio_no_requiera_aprobacion(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $espacio->update(['requiere_aprobacion' => false]);
        Sanctum::actingAs($propietario);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];
        $fecha = now()->addDays(3)->format('Y-m-d');

        $this->postJson('/api/reservas', $this->payload($espacio, $unidad, $fecha), $headers)
            ->assertCreated()
            ->assertJsonPath('reserva.estado', 'pendiente');

        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $admin->getKey(),
            'proyecto_id' => $proyecto->getKey(),
            'tipo' => 'reservas',
            'titulo' => 'Nueva solicitud de reserva',
        ]);
    }

    public function test_rechazo_limita_motivo_a_100_caracteres(): void
    {
        [$proyecto, $unidad, $propietario, $espacio] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];
        $fecha = now()->addDays(3)->format('Y-m-d');

        Sanctum::actingAs($propietario);
        $id = $this->postJson('/api/reservas', $this->payload($espacio, $unidad, $fecha), $headers)
            ->assertCreated()
            ->json('reserva.id');

        Sanctum::actingAs($admin);
        $this->postJson("/api/reservas/{$id}/rechazar", [
            'motivo' => str_repeat('a', 101),
        ], $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors('motivo');

        $this->postJson("/api/reservas/{$id}/rechazar", [
            'motivo' => str_repeat('b', 100),
        ], $headers)
            ->assertOk()
            ->assertJsonPath('reserva.estado', 'rechazada');
    }

    /**
     * @return array{0: Proyecto, 1: UnidadPrincipal, 2: User, 3: InstalacionExtra}
     */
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
            'fecha_inicio' => now()->subYear()->format('Y-m-d'),
            'es_actual' => true,
        ]);
        $espacio = InstalacionExtra::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'nombre' => 'Quincho',
            'capacidad' => 20,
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

    private function crearReserva(
        Proyecto $proyecto,
        InstalacionExtra $espacio,
        User $usuario,
        string $fecha,
        EstadoReserva $estado = EstadoReserva::Pendiente,
    ): Reserva {
        return Reserva::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'instalacion_extra_id' => $espacio->getKey(),
            'unidad_principal_id' => UnidadPrincipal::factory()->create()->getKey(),
            'usuario_id' => $usuario->getKey(),
            'fecha' => $fecha,
            'estado' => $estado->value,
        ]);
    }
}
