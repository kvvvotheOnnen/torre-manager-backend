<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\ReporteHistorialSolicitudesResidente;

interface GeneradorPdfHistorialSolicitudesResidenteInterface
{
    /** Devuelve los bytes del PDF. */
    public function generar(ReporteHistorialSolicitudesResidente $reporte): string;
}
