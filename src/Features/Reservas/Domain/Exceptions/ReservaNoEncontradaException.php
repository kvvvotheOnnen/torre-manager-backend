<?php

namespace Features\Reservas\Domain\Exceptions;

use RuntimeException;

final class ReservaNoEncontradaException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('La reserva no existe.');
    }
}
