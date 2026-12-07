<?php

namespace Features\Votaciones\Domain\Exceptions;

use RuntimeException;

final class OpcionVotacionInvalidaException extends RuntimeException
{
    public static function porqueNoPertenece(): self
    {
        return new self('La opción seleccionada no pertenece a esta votación.');
    }
}
