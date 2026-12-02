<?php

namespace Features\ControlAcceso\Domain\Entities;

enum TipoPersona: string
{
    case Propietario = 'propietario';
    case Arrendatario = 'arrendatario';
    case Residente = 'residente';
    case Familiar = 'familiar';
    case Visita = 'visita';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Propietario => 'Propietario',
            self::Arrendatario => 'Arrendatario',
            self::Residente => 'Residente',
            self::Familiar => 'Familiar',
            self::Visita => 'Visita',
            self::Otro => 'Otro',
        };
    }

    public static function desdeVinculo(?string $tipoVinculo): self
    {
        return match ($tipoVinculo) {
            'propietario' => self::Propietario,
            'arrendatario' => self::Arrendatario,
            'residente' => self::Residente,
            'familiar' => self::Familiar,
            default => self::Otro,
        };
    }
}
