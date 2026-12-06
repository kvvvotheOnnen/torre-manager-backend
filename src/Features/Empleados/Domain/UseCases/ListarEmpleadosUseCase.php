<?php

namespace Features\Empleados\Domain\UseCases;

use Features\Empleados\Domain\Entities\Empleado;
use Features\Empleados\Domain\Repositories\EmpleadosRepositoryInterface;

final class ListarEmpleadosUseCase
{
    public function __construct(
        private readonly EmpleadosRepositoryInterface $repository,
    ) {}

    /** @return Empleado[] */
    public function execute(string $proyectoId): array
    {
        return $this->repository->listar($proyectoId);
    }
}
