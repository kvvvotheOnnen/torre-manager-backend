<?php

namespace Features\Reportes\Domain\Exceptions;

use RuntimeException;

final class UnidadReporteNoEncontradaException extends RuntimeException
{
    public static function enProyecto(): self
    {
        return new self('La unidad no existe en el proyecto activo.');
    }
}
