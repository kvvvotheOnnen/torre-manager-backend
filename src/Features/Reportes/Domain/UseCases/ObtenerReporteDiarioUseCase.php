<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Entities\ReporteDiario;
use Features\Reportes\Domain\Repositories\ReporteDiarioRepositoryInterface;

final class ObtenerReporteDiarioUseCase
{
    public function __construct(
        private readonly ReporteDiarioRepositoryInterface $reportes,
    ) {}

    public function execute(string $proyectoId, string $fecha): ?ReporteDiario
    {
        return $this->reportes->buscar($proyectoId, $fecha);
    }
}
