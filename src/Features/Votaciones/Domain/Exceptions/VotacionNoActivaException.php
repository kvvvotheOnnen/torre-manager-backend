<?php

namespace Features\Votaciones\Domain\Exceptions;

use RuntimeException;

final class VotacionNoActivaException extends RuntimeException
{
    public static function porqueNoEstaActiva(): self
    {
        return new self('La votación no está activa en este momento.');
    }
}
