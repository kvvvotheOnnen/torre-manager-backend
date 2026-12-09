<?php

namespace Features\Reservas\Domain\Exceptions;

use RuntimeException;

final class PagoReservaInvalidoException extends RuntimeException
{
    public static function porqueReservaNoPagable(): self
    {
        return new self('La reserva no se encuentra disponible para pago.');
    }

    public static function porquePagoNoEncontrado(): self
    {
        return new self('El pago de la reserva no existe.');
    }

    public static function porquePagoVencido(): self
    {
        return new self('El plazo para pagar la reserva venció.');
    }
}
