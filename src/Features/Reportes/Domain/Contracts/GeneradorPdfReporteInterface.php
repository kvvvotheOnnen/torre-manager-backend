<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\ContenidoReporteDiario;

interface GeneradorPdfReporteInterface
{
    public function generar(ContenidoReporteDiario $contenido, bool $parcial = false): string;
}
