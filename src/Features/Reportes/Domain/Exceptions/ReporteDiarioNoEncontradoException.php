<?php

namespace Features\Reportes\Domain\Exceptions;

use RuntimeException;

final class ReporteDiarioNoEncontradoException extends RuntimeException
{
    public static function porqueNoExiste(string $fecha): self
    {
        return new self("No existe un reporte generado para la fecha {$fecha}.");
    }

    public static function porqueNoTieneArchivo(string $fecha): self
    {
        return new self("El reporte de la fecha {$fecha} no tiene un PDF disponible.");
    }
}
