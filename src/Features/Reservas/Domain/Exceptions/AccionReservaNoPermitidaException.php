<?php

namespace Features\Reservas\Domain\Exceptions;

use RuntimeException;

final class AccionReservaNoPermitidaException extends RuntimeException
{
    public static function porqueNoEsPropia(): self
    {
        return new self('Solo puedes cancelar tus propias reservas.');
    }

    public static function porqueElEstadoNoLoPermite(): self
    {
        return new self('La reserva no se encuentra en un estado que permita esta acción.');
    }

    public static function porqueNoHabitaLaUnidad(): self
    {
        return new self('La unidad indicada no está asociada a tu usuario.');
    }

    public static function porqueNoPuedeGestionar(): self
    {
        return new self('No tienes permisos para gestionar esta reserva.');
    }
}
