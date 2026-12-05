<?php

namespace Features\Empleados\Domain\Exceptions;

use RuntimeException;

final class EmpleadoDuplicadoException extends RuntimeException
{
    public static function porqueRutYaExiste(): self
    {
        return new self('El RUT ya está registrado entre los trabajadores de este proyecto.');
    }
}
