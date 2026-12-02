<?php

namespace Features\ControlAcceso\Domain\Entities;

enum TipoVehiculo: string
{
    case Residente = 'residente';
    case Visita = 'visita';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Residente => 'Residente',
            self::Visita => 'Visita',
            self::Otro => 'Otro',
        };
    }
}
