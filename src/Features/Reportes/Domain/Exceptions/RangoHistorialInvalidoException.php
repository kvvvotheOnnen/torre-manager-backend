<?php

namespace Features\Reportes\Domain\Exceptions;

use InvalidArgumentException;

final class RangoHistorialInvalidoException extends InvalidArgumentException
{
    public static function porFormato(string $valor): self
    {
        return new self("El mes {$valor} debe tener formato AAAA-MM.");
    }

    public static function porOrden(): self
    {
        return new self('El mes de inicio no puede ser posterior al mes de término.');
    }

    public static function porFuturo(string $periodo): self
    {
        return new self("El mes {$periodo} aún no comienza.");
    }

    public static function porTope(int $meses): self
    {
        return new self("El historial abarca como máximo los últimos {$meses} meses.");
    }
}
