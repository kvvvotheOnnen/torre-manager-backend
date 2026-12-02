<?php

namespace Features\Comunicados\Domain\Entities;

enum EstadoComunicado: string
{
    case Publicada = 'publicada';
    case Activa = 'activa';
    case Resuelta = 'resuelta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Publicada => 'Publicada',
            self::Activa => 'Activa',
            self::Resuelta => 'Resuelta',
        };
    }
}
