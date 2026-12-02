<?php

namespace Features\ControlAcceso\Domain\Exceptions;

use RuntimeException;

final class VisitaNoEncontradaException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('La visita no existe.');
    }
}
