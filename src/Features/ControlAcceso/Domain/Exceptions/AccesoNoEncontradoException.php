<?php

namespace Features\ControlAcceso\Domain\Exceptions;

use RuntimeException;

final class AccesoNoEncontradoException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('El registro de acceso no existe.');
    }
}
