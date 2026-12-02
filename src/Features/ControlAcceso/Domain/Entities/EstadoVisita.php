<?php

namespace Features\ControlAcceso\Domain\Entities;

enum EstadoVisita: string
{
    case Autorizada = 'autorizada';
    case EnCurso = 'en_curso';
    case Finalizada = 'finalizada';
    case Cancelada = 'cancelada';
    case Vencida = 'vencida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Autorizada => 'Autorizada',
            self::EnCurso => 'Dentro',
            self::Finalizada => 'Finalizada',
            self::Cancelada => 'Cancelada',
            self::Vencida => 'Vencida',
        };
    }

    public function estaActiva(): bool
    {
        return in_array($this, [self::Autorizada, self::EnCurso], true);
    }

    public function puedeCancelar(): bool
    {
        return $this === self::Autorizada;
    }
}
