<?php

namespace Features\Reservas\Domain\Entities;

enum EstadoPagoReserva: string
{
    case Iniciado = 'iniciado';
    case Pendiente = 'pendiente';
    case Aprobado = 'aprobado';
    case Rechazado = 'rechazado';
    case Cancelado = 'cancelado';
    case Expirado = 'expirado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Iniciado => 'Pago iniciado',
            self::Pendiente => 'Pago pendiente',
            self::Aprobado => 'Pagado',
            self::Rechazado => 'Pago rechazado',
            self::Cancelado => 'Pago cancelado',
            self::Expirado => 'Pago expirado',
        };
    }

    public function permitePago(): bool
    {
        return $this === self::Pendiente || $this === self::Rechazado;
    }
}
