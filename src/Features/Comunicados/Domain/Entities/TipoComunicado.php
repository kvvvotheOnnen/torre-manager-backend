<?php

namespace Features\Comunicados\Domain\Entities;

enum TipoComunicado: string
{
    case Noticia = 'noticia';
    case Alerta = 'alerta';

    public function etiqueta(): string
    {
        return $this === self::Alerta ? 'Alerta urgente' : 'Noticia';
    }

    public function esAlerta(): bool
    {
        return $this === self::Alerta;
    }

    /** @return string[] */
    public static function valores(): array
    {
        return array_map(fn (self $tipo): string => $tipo->value, self::cases());
    }
}
