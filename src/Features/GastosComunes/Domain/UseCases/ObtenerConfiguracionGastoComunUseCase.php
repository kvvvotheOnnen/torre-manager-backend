<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\ConfiguracionGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ObtenerConfiguracionGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    public function execute(string $proyectoId): ConfiguracionGastoComun
    {
        return $this->repository->obtenerConfiguracion($proyectoId);
    }
}
