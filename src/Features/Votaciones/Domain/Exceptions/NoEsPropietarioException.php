<?php

namespace Features\Votaciones\Domain\Exceptions;

use RuntimeException;

final class NoEsPropietarioException extends RuntimeException
{
    public static function porqueNoTieneVinculoPropietario(): self
    {
        return new self('Solo los propietarios pueden votar en esta votación.');
    }
}
