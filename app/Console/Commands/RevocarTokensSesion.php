<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Laravel\Sanctum\PersonalAccessToken;

final class RevocarTokensSesion extends Command
{
    protected $signature = 'auth:revocar-tokens
                            {--usuario= : ID del usuario cuyos tokens se revocan}
                            {--force : Confirma la revocación de todos los tokens}';

    protected $description = 'Revoca los tokens de sesión (Sanctum) para forzar un nuevo inicio de sesión.';

    public function handle(): int
    {
        $usuarioId = $this->option('usuario');

        if ($usuarioId !== null && $usuarioId !== '') {
            $revocados = PersonalAccessToken::query()
                ->where('tokenable_type', User::class)
                ->where('tokenable_id', $usuarioId)
                ->delete();

            $this->info("Tokens revocados para el usuario {$usuarioId}: {$revocados}.");

            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            $this->error('Usa --force para revocar todos los tokens o --usuario=<id> para uno solo.');

            return self::FAILURE;
        }

        $revocados = PersonalAccessToken::query()
            ->where('tokenable_type', User::class)
            ->delete();

        $this->info("Tokens revocados: {$revocados}.");

        return self::SUCCESS;
    }
}
