<?php

namespace Features\Empleados\Domain\Exceptions;

use RuntimeException;

final class EmpleadoNoEncontradoException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('El trabajador no existe en este proyecto.');
    }
}
