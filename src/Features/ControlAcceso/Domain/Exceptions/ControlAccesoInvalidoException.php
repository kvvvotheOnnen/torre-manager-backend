<?php

namespace Features\ControlAcceso\Domain\Exceptions;

use RuntimeException;

final class ControlAccesoInvalidoException extends RuntimeException
{
    public static function porque(string $mensaje): self
    {
        return new self($mensaje);
    }
}
