<?php

namespace Features\Comunicados\Domain\Entities;

enum DestinatariosComunicado: string
{
    case TodaLaComunidad = 'toda_la_comunidad';
    case Propietarios = 'propietarios';
    case Residentes = 'residentes';

    public function etiqueta(): string
    {
        return match ($this) {
            self::TodaLaComunidad => 'Toda la comunidad',
            self::Propietarios => 'Solo propietarios',
            self::Residentes => 'Solo residentes',
        };
    }

    /** @return string[] */
    public static function valores(): array
    {
        return array_map(fn (self $destinatarios): string => $destinatarios->value, self::cases());
    }
}
