<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\ReporteHistorialQuincho;

interface GeneradorPdfHistorialQuinchoInterface
{
    /** Devuelve los bytes del PDF. */
    public function generar(ReporteHistorialQuincho $reporte): string;
}
