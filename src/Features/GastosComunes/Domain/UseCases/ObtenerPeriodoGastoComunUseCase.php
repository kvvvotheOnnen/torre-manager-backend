<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ObtenerPeriodoGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    public function execute(string $proyectoId, string $periodo): PeriodoGastoComun
    {
        return $this->repository->obtenerPeriodo($proyectoId, $periodo);
    }
}
