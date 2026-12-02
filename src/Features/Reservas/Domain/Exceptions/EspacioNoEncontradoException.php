<?php

namespace Features\Reservas\Domain\Exceptions;

use RuntimeException;

final class EspacioNoEncontradoException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('El espacio solicitado no existe.');
    }
}
