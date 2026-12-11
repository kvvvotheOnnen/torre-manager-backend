<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\ReporteHistorialGastoComunUnidad;

interface GeneradorPdfHistorialGastoComunUnidadInterface
{
    public function generar(ReporteHistorialGastoComunUnidad $reporte): string;
}
