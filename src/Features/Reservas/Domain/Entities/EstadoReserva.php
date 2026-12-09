<?php

namespace Features\Reservas\Domain\Entities;

enum EstadoReserva: string
{
    case Pendiente = 'pendiente';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';
    case Cancelada = 'cancelada';
    case Expirada = 'expirada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de aprobación',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
            self::Cancelada => 'Cancelada',
            self::Expirada => 'Expirada por falta de pago',
        };
    }

    public function estaActiva(): bool
    {
        return $this === self::Pendiente || $this === self::Aprobada;
    }
}
