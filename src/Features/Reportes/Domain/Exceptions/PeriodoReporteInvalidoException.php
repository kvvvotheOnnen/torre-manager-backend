<?php

namespace Features\Reportes\Domain\Exceptions;

use InvalidArgumentException;

final class PeriodoReporteInvalidoException extends InvalidArgumentException
{
    public static function porFormato(string $periodo): self
    {
        return new self("El período {$periodo} debe tener formato AAAA-MM.");
    }

    public static function porFecha(string $fecha): self
    {
        return new self("La fecha {$fecha} debe ser una fecha real con formato AAAA-MM-DD.");
    }

    public static function porFuturo(string $periodo): self
    {
        return new self("El período {$periodo} aún no comienza.");
    }

    public static function porNoCerrado(string $clave): self
    {
        return new self("El período {$clave} aún no termina; usa la vista previa para ver sus movimientos.");
    }

    public static function porTipo(string $tipo): self
    {
        return new self("El tipo de reporte {$tipo} no existe.");
    }

    public static function porDiaCorte(int $dia): self
    {
        return new self("El día de corte {$dia} debe estar entre 1 y 28.");
    }
}
