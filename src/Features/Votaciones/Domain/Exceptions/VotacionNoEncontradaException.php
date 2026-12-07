<?php

namespace Features\Votaciones\Domain\Exceptions;

use RuntimeException;

final class VotacionNoEncontradaException extends RuntimeException
{
    public static function porqueNoExiste(): self
    {
        return new self('La votación no existe en este proyecto.');
    }
}
