<?php

namespace Features\Reservas\Domain\Entities;

enum EstadoDia: string
{
    case Disponible = 'disponible';
    case Pendiente = 'pendiente';
    case Ocupado = 'ocupado';
    case Propio = 'propio';
    case Pasado = 'pasado';
    case Bloqueado = 'bloqueado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Pendiente => 'Pendiente de aprobación',
            self::Ocupado => 'Agendado por otro residente',
            self::Propio => 'Tu reserva',
            self::Pasado => 'No disponible',
            self::Bloqueado => 'No disponible',
        };
    }
}
