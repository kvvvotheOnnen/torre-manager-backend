<?php

namespace Features\Empleados\Domain\UseCases;

use Features\Empleados\Domain\Entities\Empleado;
use Features\Empleados\Domain\Repositories\EmpleadosRepositoryInterface;
use InvalidArgumentException;

final class ActualizarSueldoEmpleadoUseCase
{
    private const SUELDO_MAXIMO = 999999999;

    public function __construct(
        private readonly EmpleadosRepositoryInterface $repository,
    ) {}

    /**
     * @throws InvalidArgumentException
     */
    public function execute(
        string $id,
        string $proyectoId,
        string $usuarioId,
        int $sueldoBruto,
    ): Empleado {
        if ($sueldoBruto < 1 || $sueldoBruto > self::SUELDO_MAXIMO) {
            throw new InvalidArgumentException(
                'El sueldo bruto debe ser un entero entre 1 y '.self::SUELDO_MAXIMO.'.',
            );
        }

        return $this->repository->actualizarSueldo(
            $id,
            $proyectoId,
            $usuarioId,
            $sueldoBruto,
        );
    }
}
