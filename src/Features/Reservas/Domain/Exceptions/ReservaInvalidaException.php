<?php

namespace Features\Reservas\Domain\Exceptions;

use RuntimeException;

final class ReservaInvalidaException extends RuntimeException
{
    public static function porque(string $motivo): self
    {
        return new self($motivo);
    }
}
