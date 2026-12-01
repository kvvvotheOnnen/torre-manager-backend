<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\EstadoCuentaGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ObtenerEstadoCuentaGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    public function execute(string $usuarioId, string $proyectoId): EstadoCuentaGastoComun
    {
        return $this->repository->obtenerEstadoCuenta($usuarioId, $proyectoId);
    }
}
