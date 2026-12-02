<?php

namespace Features\Comunicados\Domain\Exceptions;

use RuntimeException;

final class AccionComunicadoNoPermitidaException extends RuntimeException
{
    public static function porqueElTipoNoLoPermite(): self
    {
        return new self('Esta acción no está permitida para el tipo de comunicado.');
    }
}
