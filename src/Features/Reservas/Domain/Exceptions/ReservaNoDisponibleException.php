<?php

namespace Features\Reservas\Domain\Exceptions;

use RuntimeException;

final class ReservaNoDisponibleException extends RuntimeException
{
    public static function porqueElDiaEstaOcupado(): self
    {
        return new self('El día seleccionado ya no está disponible.');
    }
}
