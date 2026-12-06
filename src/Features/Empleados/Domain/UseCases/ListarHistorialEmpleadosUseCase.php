<?php

namespace Features\Empleados\Domain\UseCases;

use Features\Empleados\Domain\Entities\EmpleadoHistorial;
use Features\Empleados\Domain\Repositories\EmpleadosRepositoryInterface;

final class ListarHistorialEmpleadosUseCase
{
    public function __construct(
        private readonly EmpleadosRepositoryInterface $repository,
    ) {}

    /** @return EmpleadoHistorial[] */
    public function execute(string $proyectoId, int $limite = 100): array
    {
        return $this->repository->listarHistorial($proyectoId, $limite);
    }
}
