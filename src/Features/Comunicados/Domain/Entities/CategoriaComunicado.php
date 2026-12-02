<?php

namespace Features\Comunicados\Domain\Entities;

enum CategoriaComunicado: string
{
    case Comunidad = 'comunidad';
    case Mantenimiento = 'mantenimiento';
    case Seguridad = 'seguridad';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Comunidad => 'Comunidad',
            self::Mantenimiento => 'Mantenimiento',
            self::Seguridad => 'Seguridad',
        };
    }

    /** @return string[] */
    public static function valores(): array
    {
        return array_map(fn (self $categoria): string => $categoria->value, self::cases());
    }
}
