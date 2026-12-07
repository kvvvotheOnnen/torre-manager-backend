<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\ConfiguracionControlAcceso;
use App\Models\Proyecto;
use App\Models\RegistroAcceso;
use App\Models\RegistroVehiculo;
use App\Models\UnidadAccesoria;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use App\Models\Visita;
use Carbon\CarbonImmutable;
use Features\ControlAcceso\Domain\Entities\EstadoVisita;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ControlAccesoTest extends TestCase
{
    use RefreshDatabase;

    public function test_residente_crea_visita_solo_para_su_unidad_y_puede_cancelarla(): void
    {
        [$proyecto, $unidad, $propietario] = $this->estructura();
        $otro = $this->usuarioConRol('residente', $proyecto);
        $ajena = $this->unidadDe($proyecto);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

        Sanctum::actingAs($propietario);
        $this->postJson('/api/control-acceso/mis-visitas', $this->payloadVisita($unidad), $headers)
            ->assertCreated()
            ->assertJsonPath('visita.estado', 'autorizada')
            ->assertJsonPath('visita.puede_cancelar', true);

        $this->assertDatabaseHas('visitas', [
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'estado' => 'autorizada',
        ]);

        $this->postJson('/api/control-acceso/mis-visitas', $this->payloadVisita($ajena), $headers)
            ->assertForbidden();

        $id = (string) Visita::query()->value('id');
        Sanctum::actingAs($otro);
        $this->postJson("/api/control-acceso/mis-visitas/{$id}/cancelar", [], $headers)
            ->assertForbidden();

        Sanctum::actingAs($propietario);
        $this->getJson('/api/control-acceso/mis-visitas', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'visitas');

        $this->postJson("/api/control-acceso/mis-visitas/{$id}/cancelar", [], $headers)
            ->assertOk()
            ->assertJsonPath('visita.estado', 'cancelada');
    }

    public function test_conserje_registra_visita_con_estacionamiento_y_luego_su_salida(): void
    {
        [$proyecto, $unidad, $propietario] = $this->estructura();
        $conserje = $this->usuarioConRol('conserje', $proyecto);
        $this->configurar($proyecto, '23:59');
        $estacionamiento = $this->estacionamientoVisita($proyecto);
        $visita = $this->visitaDeHoy($proyecto, $unidad, $propietario, true);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

        Sanctum::actingAs($conserje);
        $response = $this->postJson('/api/control-acceso/accesos', [
            'tipo_persona' => 'visita',
            'visita_id' => $visita->getKey(),
            'patente' => 'ABCD12',
            'usar_estacionamiento' => true,
            'estacionamiento_id' => $estacionamiento->getKey(),
        ], $headers)->assertCreated();

        $response
            ->assertJsonPath('acceso.esta_dentro', true)
            ->assertJsonPath('acceso.vehiculo.estacionamiento_identificador', 'V-01')
            ->assertJsonPath('acceso.vehiculo.tipo_vehiculo', 'visita');

        $this->assertDatabaseHas('visitas', [
            'id' => $visita->getKey(),
            'estado' => 'en_curso',
        ]);
        $this->assertDatabaseHas('registros_vehiculo', [
            'visita_id' => $visita->getKey(),
            'estacionamiento_id' => $estacionamiento->getKey(),
            'patente' => 'ABCD12',
            'salida_en' => null,
        ]);

        $accesoId = (string) $response->json('acceso.id');

        $this->postJson("/api/control-acceso/accesos/{$accesoId}/salida", [
            'cerrar_vehiculo' => true,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('salida.tipo_movimiento', 'salida');

        $this->assertDatabaseHas('visitas', [
            'id' => $visita->getKey(),
            'estado' => 'finalizada',
        ]);
        $this->assertNotNull(RegistroVehiculo::query()->first()?->salida_en);
    }

    public function test_no_permite_dos_vehiculos_en_el_mismo_estacionamiento_de_visita(): void
    {
        [$proyecto, $unidad, $propietario] = $this->estructura();
        $conserje = $this->usuarioConRol('conserje', $proyecto);
        $this->configurar($proyecto, '23:59');
        $estacionamiento = $this->estacionamientoVisita($proyecto);
        $primera = $this->visitaDeHoy($proyecto, $unidad, $propietario, true);
        $segunda = $this->visitaDeHoy($proyecto, $unidad, $propietario, true);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

        Sanctum::actingAs($conserje);
        $this->postJson('/api/control-acceso/accesos', [
            'tipo_persona' => 'visita',
            'visita_id' => $primera->getKey(),
            'patente' => 'AAAA11',
            'usar_estacionamiento' => true,
            'estacionamiento_id' => $estacionamiento->getKey(),
        ], $headers)->assertCreated();

        $this->postJson('/api/control-acceso/accesos', [
            'tipo_persona' => 'visita',
            'visita_id' => $segunda->getKey(),
            'patente' => 'BBBB22',
            'usar_estacionamiento' => true,
            'estacionamiento_id' => $estacionamiento->getKey(),
        ], $headers)->assertStatus(409);

        $this->assertSame(1, RegistroVehiculo::query()->count());
    }

    public function test_registra_ingreso_de_propietario_con_su_estacionamiento_asignado(): void
    {
        [$proyecto, $unidad, $propietario] = $this->estructura();
        $conserje = $this->usuarioConRol('conserje', $proyecto);
        $estacionamiento = UnidadAccesoria::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'identificador' => 'E-01',
            'tipo' => 'estacionamiento',
            'asignacion' => 'departamento',
        ]);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

        Sanctum::actingAs($conserje);
        $this->postJson('/api/control-acceso/accesos', [
            'tipo_persona' => 'propietario',
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_residente_id' => $propietario->getKey(),
            'nombre' => $propietario->nombre,
            'patente' => 'RES123',
            'usar_estacionamiento' => true,
            'estacionamiento_id' => $estacionamiento->getKey(),
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('acceso.tipo_persona', 'propietario')
            ->assertJsonPath('acceso.vehiculo.tipo_vehiculo', 'residente')
            ->assertJsonPath('acceso.vehiculo.vigencia_hasta', null);

        $this->assertDatabaseHas('registros_vehiculo', [
            'unidad_principal_id' => $unidad->getKey(),
            'estacionamiento_id' => $estacionamiento->getKey(),
            'patente' => 'RES123',
            'vigencia_hasta' => null,
        ]);
    }

    public function test_bloquea_estacionamiento_de_visita_fuera_del_horario_configurado(): void
    {
        [$proyecto, $unidad, $propietario] = $this->estructura();
        $conserje = $this->usuarioConRol('conserje', $proyecto);
        $this->configurar($proyecto, '00:00');
        $this->estacionamientoVisita($proyecto);
        $visita = $this->visitaDeHoy($proyecto, $unidad, $propietario, true);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

        Sanctum::actingAs($conserje);
        $this->postJson('/api/control-acceso/accesos', [
            'tipo_persona' => 'visita',
            'visita_id' => $visita->getKey(),
            'patente' => 'FUERA1',
            'usar_estacionamiento' => true,
        ], $headers)->assertStatus(409);

        $this->assertSame(0, RegistroAcceso::query()->where('tipo_movimiento', 'entrada')->count());
    }

    public function test_solo_administrador_configura_y_el_modulo_deshabilitado_deniega(): void
    {
        [$proyecto, $unidad, $propietario] = $this->estructura();
        $admin = $this->usuarioConRol('administrador', $proyecto);
        $conserje = $this->usuarioConRol('conserje', $proyecto);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

        Sanctum::actingAs($admin);
        $this->putJson('/api/control-acceso/configuracion', [
            'hora_limite' => '21:30',
            'minutos_tolerancia' => 10,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('configuracion.hora_limite_estacionamiento_visita', '21:30')
            ->assertJsonPath('configuracion.minutos_tolerancia', 10);

        Sanctum::actingAs($conserje);
        $this->putJson('/api/control-acceso/configuracion', [
            'hora_limite' => '20:00',
            'minutos_tolerancia' => 0,
        ], $headers)->assertForbidden();

        $otroProyecto = Proyecto::factory()->create([
            'modulos_deshabilitados' => ['control_acceso'],
        ]);
        $residenteOtro = $this->usuarioConRol('residente', $otroProyecto);

        Sanctum::actingAs($residenteOtro);
        $this->getJson('/api/control-acceso/mis-visitas', [
            'X-Proyecto-Id' => (string) $otroProyecto->getKey(),
        ])->assertForbidden();
    }

    public function test_bitacora_aisla_registros_por_proyecto(): void
    {
        [$proyecto, $unidad, $propietario] = $this->estructura();
        $conserje = $this->usuarioConRol('conserje', $proyecto);
        $this->configurar($proyecto, '23:59');
        $visita = $this->visitaDeHoy($proyecto, $unidad, $propietario, false);
        $headers = ['X-Proyecto-Id' => (string) $proyecto->getKey()];

        Sanctum::actingAs($conserje);
        $this->postJson('/api/control-acceso/accesos', [
            'tipo_persona' => 'visita',
            'visita_id' => $visita->getKey(),
        ], $headers)->assertCreated();

        $this->getJson('/api/control-acceso/bitacora', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'accesos')
            ->assertJsonPath('accesos.0.esta_dentro', true);

        $otroProyecto = Proyecto::factory()->create();
        $this->usuarioConRol('conserje', $otroProyecto);
        $conserjeOtro = User::query()->where('rol', 'conserje')->latest('id')->firstOrFail();

        Sanctum::actingAs($conserjeOtro);
        $this->getJson('/api/control-acceso/bitacora', [
            'X-Proyecto-Id' => (string) $otroProyecto->getKey(),
        ])->assertOk()->assertJsonCount(0, 'accesos');
    }

    public function test_visitas_pasadas_lista_finalizadas_canceladas_y_expiradas_como_vencidas(): void
    {
        [$proyecto, $unidad, $propietario] = $this->estructura();
        $conserje = $this->usuarioConRol('conserje', $proyecto);

        $ayer = CarbonImmutable::now('America/Santiago')->subDay()->format('Y-m-d');
        $manana = CarbonImmutable::now('America/Santiago')->addDay()->format('Y-m-d');

        $finalizada = Visita::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'creado_por' => $propietario->getKey(),
            'nombre_visitante' => 'Rodrigo Muñoz',
            'fecha' => $ayer,
            'hora_desde' => '19:00',
            'hora_hasta' => '23:30',
            'estado' => EstadoVisita::Finalizada->value,
        ]);

        $expiradaAutorizada = Visita::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'creado_por' => $propietario->getKey(),
            'nombre_visitante' => 'Técnico VTR',
            'fecha' => $ayer,
            'hora_desde' => '10:00',
            'hora_hasta' => '13:00',
            'estado' => EstadoVisita::Autorizada->value,
        ]);

        $cancelada = Visita::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'creado_por' => $propietario->getKey(),
            'nombre_visitante' => 'Carolina Díaz',
            'fecha' => $manana,
            'hora_desde' => '16:00',
            'hora_hasta' => '20:00',
            'estado' => EstadoVisita::Cancelada->value,
        ]);

        // Visita futura autorizada (activa): NO debe aparecer en visitas pasadas.
        Visita::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'creado_por' => $propietario->getKey(),
            'nombre_visitante' => 'Visita Futura Activa',
            'fecha' => $manana,
            'hora_desde' => '18:00',
            'hora_hasta' => '21:00',
            'estado' => EstadoVisita::Autorizada->value,
        ]);

        // Visita de otro proyecto: NO debe aparecer.
        [$otroProyecto, $otraUnidad, $otroPropietario] = $this->estructura();
        Visita::factory()->create([
            'proyecto_id' => $otroProyecto->getKey(),
            'unidad_principal_id' => $otraUnidad->getKey(),
            'usuario_id' => $otroPropietario->getKey(),
            'creado_por' => $otroPropietario->getKey(),
            'nombre_visitante' => 'Visita Otro Proyecto',
            'fecha' => $ayer,
            'estado' => EstadoVisita::Finalizada->value,
        ]);

        Sanctum::actingAs($conserje);

        $response = $this->getJson('/api/control-acceso/visitas-pasadas', [
            'X-Proyecto-Id' => (string) $proyecto->getKey(),
        ])->assertOk()->assertJsonCount(3, 'visitas');

        $visitas = collect($response->json('visitas'))->keyBy('id');

        $this->assertSame('finalizada', $visitas[(string) $finalizada->getKey()]['estado']);
        $this->assertSame('vencida', $visitas[(string) $expiradaAutorizada->getKey()]['estado']);
        $this->assertSame('Vencida', $visitas[(string) $expiradaAutorizada->getKey()]['estado_etiqueta']);
        $this->assertSame('cancelada', $visitas[(string) $cancelada->getKey()]['estado']);

        Sanctum::actingAs($propietario);
        $this->getJson('/api/control-acceso/visitas-pasadas', [
            'X-Proyecto-Id' => (string) $proyecto->getKey(),
        ])->assertForbidden();
    }

    /**
     * @return array{0: Proyecto, 1: UnidadPrincipal, 2: User}
     */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create();
        $unidad = $this->unidadDe($proyecto);
        $propietario = $this->usuarioConRol('propietario', $proyecto);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'tipo_vinculo' => 'propietario',
            'fecha_inicio' => now()->subYear()->format('Y-m-d'),
            'es_actual' => true,
        ]);

        return [$proyecto, $unidad, $propietario];
    }

    private function unidadDe(Proyecto $proyecto): UnidadPrincipal
    {
        $agrupacion = Agrupacion::factory()->create(['proyecto_id' => $proyecto->getKey()]);

        return UnidadPrincipal::factory()->create([
            'agrupacion_id' => $agrupacion->getKey(),
        ]);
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

    private function configurar(Proyecto $proyecto, string $horaLimite): void
    {
        ConfiguracionControlAcceso::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'hora_limite_estacionamiento_visita' => $horaLimite,
            'minutos_tolerancia' => 15,
        ]);
    }

    private function estacionamientoVisita(Proyecto $proyecto): UnidadAccesoria
    {
        return UnidadAccesoria::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => null,
            'identificador' => 'V-01',
            'tipo' => 'estacionamiento',
            'asignacion' => 'visita',
        ]);
    }

    private function visitaDeHoy(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        User $propietario,
        bool $requiereEstacionamiento,
    ): Visita {
        return Visita::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $propietario->getKey(),
            'creado_por' => $propietario->getKey(),
            'fecha' => CarbonImmutable::now('America/Santiago')->format('Y-m-d'),
            'hora_desde' => '00:00',
            'hora_hasta' => '23:59',
            'requiere_estacionamiento' => $requiereEstacionamiento,
            'estado' => EstadoVisita::Autorizada->value,
        ]);
    }

    /** @return array<string, mixed> */
    private function payloadVisita(UnidadPrincipal $unidad): array
    {
        return [
            'unidad_principal_id' => $unidad->getKey(),
            'nombre_visitante' => 'Visita de prueba',
            'documento' => '12345678-9',
            'telefono' => '+56911111111',
            'cantidad_personas' => 2,
            'fecha' => CarbonImmutable::now('America/Santiago')->addDay()->format('Y-m-d'),
            'hora_desde' => '18:00',
            'hora_hasta' => '21:00',
            'requiere_estacionamiento' => false,
        ];
    }
}
