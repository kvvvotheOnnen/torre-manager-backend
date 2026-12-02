<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\MetricasGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ObtenerMetricasGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    public function execute(string $proyectoId, ?string $periodo = null): MetricasGastoComun
    {
        return $this->repository->obtenerMetricas($proyectoId, $periodo);
    }
}
