<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private const MENSAJE = 'Demasiados intentos de inicio de sesión. Intenta nuevamente en';

    public function test_bloquea_el_sexto_intento_sobre_la_misma_cuenta(): void
    {
        User::factory()->create(['email' => 'residente@torremanager.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->intentar('residente@torremanager.test', 'incorrecta')->assertUnauthorized();
        }

        $respuesta = $this->intentar('Residente@TorreManager.test ', 'password')
            ->assertStatus(429)
            ->assertHeader('Retry-After');

        $this->assertStringStartsWith(self::MENSAJE, (string) $respuesta->json('message'));
    }

    public function test_otra_cuenta_desde_la_misma_ip_puede_seguir_entrando(): void
    {
        User::factory()->create(['email' => 'otro@torremanager.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->intentar('atacado@torremanager.test', 'incorrecta');
        }

        $this->intentar('atacado@torremanager.test', 'incorrecta')->assertStatus(429);
        $this->intentar('otro@torremanager.test', 'password')->assertOk();
    }

    public function test_el_tope_por_ip_bloquea_aunque_cambie_el_correo(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->intentar("cuenta{$i}@torremanager.test", 'incorrecta')->assertUnauthorized();
        }

        $this->intentar('cuenta-nueva@torremanager.test', 'incorrecta')->assertStatus(429);
    }

    public function test_pasado_el_minuto_se_puede_volver_a_intentar(): void
    {
        User::factory()->create(['email' => 'residente@torremanager.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->intentar('residente@torremanager.test', 'incorrecta');
        }
        $this->intentar('residente@torremanager.test', 'password')->assertStatus(429);

        $this->travel(61)->seconds();

        $this->intentar('residente@torremanager.test', 'password')
            ->assertOk()
            ->assertJsonStructure(['access_token']);
    }

    private function intentar(string $email, string $password): TestResponse
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => $password]);
    }
}
