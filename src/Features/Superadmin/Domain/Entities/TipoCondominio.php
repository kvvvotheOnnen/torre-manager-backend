<?php

namespace Features\Superadmin\Domain\Entities;

enum TipoCondominio: string
{
    case Torres = 'torres';
    case Casas = 'casas';
    case Edificio = 'edificio';
    case Mixto = 'mixto';

    /**
     * Tipos disponibles para crear proyectos nuevos.
     *
     * Los demás casos se mantienen para compatibilidad con datos existentes y
     * lectura/edición, pero no se ofrecen en la creación.
     *
     * @return self[]
     */
    public static function creables(): array
    {
        return [self::Torres, self::Edificio];
    }

    public function puedeCrearse(): bool
    {
        return in_array($this, self::creables(), true);
    }
}
