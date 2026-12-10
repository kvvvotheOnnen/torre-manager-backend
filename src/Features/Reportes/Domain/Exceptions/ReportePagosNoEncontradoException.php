<?php

namespace Features\Reportes\Domain\Exceptions;

use RuntimeException;

final class ReportePagosNoEncontradoException extends RuntimeException
{
    public static function paraPeriodo(string $periodo): self
    {
        return new self("No existe un reporte guardado para el período {$periodo}.");
    }
}
