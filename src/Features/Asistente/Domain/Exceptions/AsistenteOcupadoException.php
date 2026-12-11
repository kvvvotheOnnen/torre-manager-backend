<?php

namespace Features\Asistente\Domain\Exceptions;

use RuntimeException;

final class AsistenteOcupadoException extends RuntimeException
{
    public static function sinCupo(): self
    {
        return new self(
            'El asistente está atendiendo muchas consultas en este momento. Intenta nuevamente en unos segundos.',
        );
    }
}
