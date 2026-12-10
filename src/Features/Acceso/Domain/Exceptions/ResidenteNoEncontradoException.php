<?php

namespace Features\Acceso\Domain\Exceptions;

use RuntimeException;

final class ResidenteNoEncontradoException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('El residente indicado no existe.');
    }
}
