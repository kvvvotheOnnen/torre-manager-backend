<?php

namespace Features\Acceso\Domain\Exceptions;

use RuntimeException;

final class SeparacionRolesException extends RuntimeException
{
    public static function porqueUsuarioEsStaff(): self
    {
        return new self('El usuario pertenece al staff y no puede vincularse a una unidad.');
    }
}
