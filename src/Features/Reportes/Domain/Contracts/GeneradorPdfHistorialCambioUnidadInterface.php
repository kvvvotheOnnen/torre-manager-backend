<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\ReporteHistorialCambioUnidad;

interface GeneradorPdfHistorialCambioUnidadInterface
{
    /** Devuelve los bytes del PDF. */
    public function generar(ReporteHistorialCambioUnidad $reporte): string;
}
