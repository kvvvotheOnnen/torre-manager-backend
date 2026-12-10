<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Entities\ReporteDiario;
use Features\Reportes\Domain\Repositories\ReporteDiarioRepositoryInterface;

final class ListarReportesDiariosUseCase
{
    public function __construct(
        private readonly ReporteDiarioRepositoryInterface $reportes,
    ) {}

    /** @return ReporteDiario[] */
    public function execute(string $proyectoId, int $limite = 30): array
    {
        return $this->reportes->listar($proyectoId, $limite);
    }
}
