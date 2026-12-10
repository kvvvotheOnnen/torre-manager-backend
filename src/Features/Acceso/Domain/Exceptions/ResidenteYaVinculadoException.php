<?php

namespace Features\Acceso\Domain\Exceptions;

use RuntimeException;

final class ResidenteYaVinculadoException extends RuntimeException
{
    public static function porqueYaTieneUnidad(): self
    {
        return new self('El residente ya tiene una unidad vinculada.');
    }
}
