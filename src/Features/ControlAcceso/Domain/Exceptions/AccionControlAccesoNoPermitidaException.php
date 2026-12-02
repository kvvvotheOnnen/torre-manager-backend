<?php

namespace Features\ControlAcceso\Domain\Exceptions;

use RuntimeException;

final class AccionControlAccesoNoPermitidaException extends RuntimeException
{
    public static function porqueNoHabitaLaUnidad(): self
    {
        return new self('No tienes permisos sobre esta unidad.');
    }

    public static function porqueNoEsSuVisita(): self
    {
        return new self('Esta visita no te pertenece.');
    }

    public static function porqueNoPuedeCancelar(): self
    {
        return new self('La visita ya no se puede cancelar.');
    }
}
