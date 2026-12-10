<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\ReportePagosGastoComun;

interface GeneradorPdfPagosGastoComunInterface
{
    /** Devuelve los bytes del PDF. */
    public function generar(ReportePagosGastoComun $reporte): string;
}
