<?php

namespace Features\ControlAcceso\Domain\Exceptions;

use RuntimeException;

final class EstacionamientoNoEncontradoException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('El estacionamiento no existe.');
    }
}
