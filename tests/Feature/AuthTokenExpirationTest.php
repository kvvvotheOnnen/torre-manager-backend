<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTokenExpirationTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_expira_segun_la_configuracion(): void
    {
        config()->set('sanctum.expiration', 60);

        $user = User::factory()->create([
            'email' => 'residente@torremanager.test',
        ]);

        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $token = (string) $login->json('access_token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertOk();

        $this->travel(61)->minutes();
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_token_con_expires_at_pasado_devuelve_401(): void
    {
        $user = User::factory()->create();
        $nuevo = $user->createToken('api');

        $nuevo->accessToken->forceFill([
            'expires_at' => now()->subMinute(),
        ])->save();

        $this->withHeader('Authorization', 'Bearer '.$nuevo->plainTextToken)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_logout_revoca_el_token_actual(): void
    {
        $user = User::factory()->create();
        $nuevo = $user->createToken('api');

        $this->withHeader('Authorization', 'Bearer '.$nuevo->plainTextToken)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$nuevo->plainTextToken)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_comando_revoca_todos_los_tokens(): void
    {
        User::factory()->count(2)->create()->each(
            fn (User $user) => $user->createToken('api'),
        );

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->artisan('auth:revocar-tokens', ['--force' => true])
            ->assertExitCode(0);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_comando_sin_force_no_revoca(): void
    {
        User::factory()->create()->createToken('api');

        $this->artisan('auth:revocar-tokens')
            ->assertExitCode(1);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }
}
