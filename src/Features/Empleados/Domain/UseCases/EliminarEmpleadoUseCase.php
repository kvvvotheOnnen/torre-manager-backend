<?php

namespace Features\Empleados\Domain\UseCases;

use Features\Empleados\Domain\Repositories\EmpleadosRepositoryInterface;

final class EliminarEmpleadoUseCase
{
    public function __construct(
        private readonly EmpleadosRepositoryInterface $repository,
    ) {}

    public function execute(string $id, string $proyectoId, string $usuarioId): void
    {
        $this->repository->eliminar($id, $proyectoId, $usuarioId);
    }
}
