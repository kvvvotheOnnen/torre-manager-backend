<?php

namespace Features\Reservas\Domain\Services;

use DateTimeImmutable;
use Features\Reservas\Domain\Entities\EspacioReservable;
use Features\Reservas\Domain\Exceptions\ReservaInvalidaException;

final class ValidarFechaReservaService
{
    public function validar(string $fecha, EspacioReservable $espacio): void
    {
        $fechaReserva = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $errores = DateTimeImmutable::getLastErrors();

        if ($fechaReserva === false
            || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))) {
            throw ReservaInvalidaException::porque('La fecha no es válida.');
        }

        $hoy = new DateTimeImmutable(now('America/Santiago')->toDateString());

        if ($fechaReserva < $hoy) {
            throw ReservaInvalidaException::porque('No puedes reservar una fecha pasada.');
        }

        $limite = $hoy->modify('+'.max(0, $espacio->diasAnticipacion()).' days');

        if ($fechaReserva > $limite) {
            throw ReservaInvalidaException::porque(
                'Solo puedes reservar con hasta '.$espacio->diasAnticipacion().' días de anticipación.'
            );
        }
    }
}
