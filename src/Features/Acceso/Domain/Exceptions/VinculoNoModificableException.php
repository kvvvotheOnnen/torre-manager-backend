<?php

namespace Features\Acceso\Domain\Exceptions;

use RuntimeException;

final class VinculoNoModificableException extends RuntimeException
{
    public static function porqueNoEstaActivo(): self
    {
        return new self('El vínculo de unidad ya no está activo.');
    }

    public static function porqueNoEsOcupacion(): self
    {
        return new self('Solo se pueden mover vínculos de ocupación.');
    }

    public static function porqueEsLaMismaUnidad(): self
    {
        return new self('La unidad de destino debe ser distinta de la actual.');
    }
}
