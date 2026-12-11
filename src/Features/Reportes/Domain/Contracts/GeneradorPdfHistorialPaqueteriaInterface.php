<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\ReporteHistorialPaqueteria;

interface GeneradorPdfHistorialPaqueteriaInterface
{
    /** Devuelve los bytes del PDF. */
    public function generar(ReporteHistorialPaqueteria $reporte): string;
}
