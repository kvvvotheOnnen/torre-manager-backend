<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinalizarProyectoAdministradoresTest extends TestCase
{
    use RefreshDatabase;

    private function autenticarSuperadmin(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());
    }

    private function crearBorrador(): string
    {
        return (string) $this->postJson('/api/superadmin/proyectos/borrador', [
            'nombre' => 'Proyecto administradores',
        ])->assertCreated()->json('id');
    }

    /** @return array<int, string> */
    private function administradoresExistentes(int $cantidad): array
    {
        return User::factory()
            ->count($cantidad)
            ->administrador()
            ->create()
            ->map(static fn (User $admin): string => (string) $admin->getKey())
            ->all();
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'tipo_condominio' => 'torres',
            'agrupaciones' => [
                [
                    'nombre' => 'Torre A',
                    'tipo' => 'torre',
                    'piso_desde' => 1,
                    'piso_hasta' => 1,
                    'unidades_por_piso' => 2,
                ],
            ],
            'modulos' => ['infraestructura'],
            'admin_ids' => [],
            'finalizar' => true,
        ], $overrides);
    }

    public function test_finaliza_creando_y_anexando_administradores_nuevos(): void
    {
        $this->autenticarSuperadmin();
        $id = $this->crearBorrador();
        $existenteId = $this->administradoresExistentes(1)[0];

        $this->patchJson("/api/superadmin/proyectos/{$id}/borrador", $this->payload([
            'admin_ids' => [$existenteId],
            'administradores_nuevos' => [
                [
                    'nombre' => 'Admin Nuevo Uno',
                    'correo' => 'nuevo.uno@example.test',
                    'password' => 'password123',
                ],
                [
                    'nombre' => 'Admin Nuevo Dos',
                    'correo' => 'nuevo.dos@example.test',
                    'password' => 'password123',
                ],
            ],
        ]))->assertOk();

        $this->assertDatabaseHas('proyectos', ['id' => $id, 'estado' => 'completo']);

        foreach (['nuevo.uno@example.test', 'nuevo.dos@example.test'] as $correo) {
            $admin = User::query()->where('email', $correo)->firstOrFail();

            $this->assertSame('administrador', $admin->rol);
            $this->assertTrue(Hash::check('password123', $admin->password));
            $this->assertDatabaseHas('proyecto_usuario', [
                'proyecto_id' => $id,
                'usuario_id' => $admin->getKey(),
                'rol' => 'administrador',
                'estado' => 'activo',
            ]);
        }

        $this->assertSame(
            3,
            DB::table('proyecto_usuario')
                ->where('proyecto_id', $id)
                ->where('rol', 'administrador')
                ->where('estado', 'activo')
                ->count(),
        );
    }

    public function test_revierte_creacion_de_administradores_si_falla_la_finalizacion(): void
    {
        $this->autenticarSuperadmin();
        $id = $this->crearBorrador();
        $usuariosAntes = User::query()->count();

        $this->patchJson("/api/superadmin/proyectos/{$id}/borrador", $this->payload([
            'modulos' => [],
            'administradores_nuevos' => [
                [
                    'nombre' => 'Admin Rollback Uno',
                    'correo' => 'rollback.uno@example.test',
                    'password' => 'password123',
                ],
                [
                    'nombre' => 'Admin Rollback Dos',
                    'correo' => 'rollback.dos@example.test',
                    'password' => 'password123',
                ],
            ],
        ]))->assertStatus(422);

        $this->assertSame($usuariosAntes, User::query()->count());
        $this->assertDatabaseHas('proyectos', ['id' => $id, 'estado' => 'borrador']);
    }

    public function test_rechaza_mas_de_ocho_administradores_en_total(): void
    {
        $this->autenticarSuperadmin();
        $id = $this->crearBorrador();
        $existentes = $this->administradoresExistentes(8);

        $this->patchJson("/api/superadmin/proyectos/{$id}/borrador", $this->payload([
            'admin_ids' => $existentes,
            'administradores_nuevos' => [
                [
                    'nombre' => 'Admin Excedente',
                    'correo' => 'excedente@example.test',
                    'password' => 'password123',
                ],
            ],
        ]))->assertStatus(422);

        $this->assertDatabaseMissing('usuarios', ['email' => 'excedente@example.test']);
        $this->assertDatabaseHas('proyectos', ['id' => $id, 'estado' => 'borrador']);
    }

    public function test_rechaza_correos_duplicados_entre_administradores_nuevos(): void
    {
        $this->autenticarSuperadmin();
        $id = $this->crearBorrador();

        $this->patchJson("/api/superadmin/proyectos/{$id}/borrador", $this->payload([
            'administradores_nuevos' => [
                [
                    'nombre' => 'Admin Repetido Uno',
                    'correo' => 'repetido@example.test',
                    'password' => 'password123',
                ],
                [
                    'nombre' => 'Admin Repetido Dos',
                    'correo' => 'REPETIDO@example.test',
                    'password' => 'password123',
                ],
            ],
        ]))->assertStatus(422);

        $this->assertDatabaseMissing('usuarios', ['email' => 'repetido@example.test']);
    }

    public function test_rechaza_finalizar_sin_administradores(): void
    {
        $this->autenticarSuperadmin();
        $id = $this->crearBorrador();

        $this->patchJson("/api/superadmin/proyectos/{$id}/borrador", $this->payload([
            'admin_ids' => [],
        ]))->assertStatus(422);

        $this->assertDatabaseHas('proyectos', ['id' => $id, 'estado' => 'borrador']);
    }
}
