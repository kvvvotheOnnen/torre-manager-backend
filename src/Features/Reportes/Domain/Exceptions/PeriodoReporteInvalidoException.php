<?php

namespace Features\Reportes\Domain\Exceptions;

use InvalidArgumentException;

final class PeriodoReporteInvalidoException extends InvalidArgumentException
{
    public static function porFormato(string $periodo): self
    {
        return new self("El período {$periodo} debe tener formato AAAA-MM.");
    }

    public static function porDiaCorte(int $dia): self
    {
        return new self("El día de corte {$dia} debe estar entre 1 y 28.");
    }
}
