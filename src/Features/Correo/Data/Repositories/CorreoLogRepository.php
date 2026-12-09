<?php

namespace Features\Correo\Data\Repositories;

use Features\Correo\Domain\Entities\Correo;
use Features\Correo\Domain\Repositories\CorreoRepositoryInterface;
use Illuminate\Support\Facades\Log;

/**
 * Implementación de desarrollo del envío de correos.
 *
 * No envía correos reales. Solo registra metadatos no sensibles para evitar
 * filtrar destinatarios o contenido de PII en los logs.
 */
final class CorreoLogRepository implements CorreoRepositoryInterface
{
    public function enviar(Correo $correo): void
    {
        Log::info('Correo simulado por el driver log.', [
            'asunto' => $correo->asunto(),
        ]);
    }
}
