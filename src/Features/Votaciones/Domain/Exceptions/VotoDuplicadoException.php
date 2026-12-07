<?php

namespace Features\Votaciones\Domain\Exceptions;

use RuntimeException;

final class VotoDuplicadoException extends RuntimeException
{
    public static function porqueYaVoto(): self
    {
        return new self('Ya emitiste tu voto en esta votación.');
    }
}
