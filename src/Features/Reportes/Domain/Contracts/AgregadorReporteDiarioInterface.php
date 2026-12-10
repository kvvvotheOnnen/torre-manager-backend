<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\ContenidoReporteDiario;

interface AgregadorReporteDiarioInterface
{
    public function generar(string $proyectoId, string $fecha): ContenidoReporteDiario;
}
