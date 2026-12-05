<?php

namespace Tests\Feature;

use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmpleadosTest extends TestCase
{
    use RefreshDatabase;

    private Proyecto $proyecto;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->proyecto = Proyecto::factory()->create();
        $this->admin = $this->usuarioEn($this->proyecto, 'administrador');
        Sanctum::actingAs($this->admin);
    }

    public function test_administrador_registra_y_lista_empleados(): void
    {
        $this->postJson('/api/empleados', [
            'nombre_completo' => 'María Pérez',
            'ocupacion' => 'Personal de limpieza',
            'rut' => '12345678-5',
            'telefono' => '+56 9 1234 5678',
            'telefono_emergencia' => '+56 9 8765 4321',
        ], $this->cabecera())->assertCreated()
            ->assertJsonPath('empleado.nombre_completo', 'María Pérez')
            ->assertJsonPath('empleado.ocupacion', 'Personal de limpieza')
            ->assertJsonPath('empleado.rut', '12345678-5')
            ->assertJsonPath('empleado.sueldo_bruto', null);

        $this->getJson('/api/empleados', $this->cabecera())
            ->assertOk()
            ->assertJsonCount(1, 'empleados')
            ->assertJsonPath('empleados.0.rut', '12345678-5');

        $this->assertDatabaseHas('empleados', [
            'proyecto_id' => $this->proyecto->getKey(),
            'rut' => '12345678-5',
            'sueldo_bruto' => null,
        ]);
        $this->assertDatabaseHas('empleados_historial', [
            'proyecto_id' => $this->proyecto->getKey(),
            'empleado_rut' => '12345678-5',
            'accion' => 'creado',
            'usuario_id' => $this->admin->getKey(),
        ]);
    }

    public function test_administrador_actualiza_sueldo_y_registra_historial(): void
    {
        $id = $this->crearEmpleado();

        $this->patchJson("/api/empleados/{$id}/sueldo", [
            'sueldo_bruto' => 550000,
        ], $this->cabecera())->assertOk()
            ->assertJsonPath('empleado.sueldo_bruto', 550000);

        $this->assertDatabaseHas('empleados', [
            'id' => $id,
            'sueldo_bruto' => 550000,
        ]);
        $this->assertDatabaseHas('empleados_historial', [
            'empleado_id' => $id,
            'accion' => 'sueldo_actualizado',
            'sueldo_anterior' => null,
            'sueldo_nuevo' => 550000,
            'usuario_id' => $this->admin->getKey(),
        ]);

        $this->patchJson("/api/empleados/{$id}/sueldo", [
            'sueldo_bruto' => 600000,
        ], $this->cabecera())->assertOk();

        $this->assertDatabaseHas('empleados_historial', [
            'empleado_id' => $id,
            'accion' => 'sueldo_actualizado',
            'sueldo_anterior' => 550000,
            'sueldo_nuevo' => 600000,
        ]);

        $this->getJson('/api/empleados/historial', $this->cabecera())
            ->assertOk()
            ->assertJsonCount(3, 'historial')
            ->assertJsonPath('historial.0.usuario_nombre', $this->admin->nombre);
    }

    public function test_administrador_elimina_empleado_y_registra_historial(): void
    {
        $id = $this->crearEmpleado();

        $this->patchJson("/api/empleados/{$id}/sueldo", [
            'sueldo_bruto' => 480000,
        ], $this->cabecera())->assertOk();

        $this->deleteJson("/api/empleados/{$id}", [], $this->cabecera())
            ->assertNoContent();

        $this->assertDatabaseMissing('empleados', ['id' => $id]);
        $this->assertDatabaseHas('empleados_historial', [
            'empleado_id' => null,
            'empleado_rut' => '12345678-5',
            'accion' => 'eliminado',
            'sueldo_anterior' => 480000,
        ]);

        $this->getJson('/api/empleados', $this->cabecera())
            ->assertOk()
            ->assertJsonCount(0, 'empleados');
    }

    public function test_rechaza_rut_duplicado_y_sueldo_invalido(): void
    {
        $this->crearEmpleado();

        $this->postJson('/api/empleados', [
            'nombre_completo' => 'Otra Persona',
            'ocupacion' => 'Jardinero',
            'rut' => '12345678-5',
            'telefono' => '999999999',
            'telefono_emergencia' => '888888888',
        ], $this->cabecera())->assertStatus(409);

        $id = (string) \App\Models\Empleado::query()->value('id');

        $this->patchJson("/api/empleados/{$id}/sueldo", [
            'sueldo_bruto' => 0,
        ], $this->cabecera())->assertUnprocessable();

        $this->postJson('/api/empleados', [
            'nombre_completo' => 'RUT Inválido',
            'ocupacion' => 'Personal de aseo',
            'rut' => '12345678-9',
            'telefono' => '999999999',
            'telefono_emergencia' => '888888888',
        ], $this->cabecera())->assertUnprocessable();
    }

    public function test_conserje_y_residente_no_pueden_acceder(): void
    {
        foreach (['conserje', 'residente'] as $rol) {
            $usuario = $this->usuarioEn($this->proyecto, $rol);
            Sanctum::actingAs($usuario);

            $this->getJson('/api/empleados', $this->cabecera())
                ->assertForbidden();

            $this->postJson('/api/empleados', [
                'nombre_completo' => 'No Permitido',
                'ocupacion' => 'Jardinero',
                'rut' => '11111111-1',
                'telefono' => '999999999',
                'telefono_emergencia' => '888888888',
            ], $this->cabecera())->assertForbidden();
        }
    }

    public function test_modulo_deshabilitado_deniega_el_acceso(): void
    {
        $this->proyecto->update([
            'modulos_deshabilitados' => ['registro_empleados'],
        ]);

        $this->getJson('/api/empleados', $this->cabecera())
            ->assertForbidden();
    }

    public function test_no_mezcla_empleados_entre_proyectos(): void
    {
        $otroProyecto = Proyecto::factory()->create();
        $this->admin->proyectos()->attach($otroProyecto, [
            'rol' => 'administrador',
            'estado' => 'activo',
        ]);

        $this->crearEmpleado();

        $this->getJson('/api/empleados', [
            'X-Proyecto-Id' => (string) $otroProyecto->getKey(),
        ])->assertOk()->assertJsonCount(0, 'empleados');
    }

    private function crearEmpleado(): string
    {
        return (string) $this->postJson('/api/empleados', [
            'nombre_completo' => 'María Pérez',
            'ocupacion' => 'Personal de limpieza',
            'rut' => '12345678-5',
            'telefono' => '+56 9 1234 5678',
            'telefono_emergencia' => '+56 9 8765 4321',
        ], $this->cabecera())->assertCreated()->json('empleado.id');
    }

    private function usuarioEn(Proyecto $proyecto, string $rol): User
    {
        $usuario = User::factory()->create(['rol' => $rol]);
        $usuario->proyectos()->attach($proyecto, [
            'rol' => $rol,
            'estado' => 'activo',
        ]);

        return $usuario;
    }

    /** @return array<string, string> */
    private function cabecera(): array
    {
        return ['X-Proyecto-Id' => (string) $this->proyecto->getKey()];
    }
}
