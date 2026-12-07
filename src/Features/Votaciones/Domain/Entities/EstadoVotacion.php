<?php

namespace Features\Votaciones\Domain\Entities;

enum EstadoVotacion: string
{
    case Programada = 'programada';
    case Activa = 'activa';
    case Cerrada = 'cerrada';

    public static function calcular(
        string $fechaInicio,
        string $fechaFin,
        ?string $hoy = null,
    ): self {
        $hoy ??= now()->timezone('America/Santiago')->toDateString();

        if ($hoy < $fechaInicio) {
            return self::Programada;
        }

        if ($hoy > $fechaFin) {
            return self::Cerrada;
        }

        return self::Activa;
    }

    public function permiteVotar(): bool
    {
        return $this === self::Activa;
    }

    public function estaCerrada(): bool
    {
        return $this === self::Cerrada;
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Programada => 'Programada',
            self::Activa => 'Activa',
            self::Cerrada => 'Cerrada',
        };
    }
}
