<?php

namespace Features\Empleados\Domain\UseCases;

use Features\Auth\Domain\Exceptions\RutInvalidoException;
use Features\Auth\Domain\ValueObjects\Rut;
use Features\Empleados\Domain\Entities\Empleado;
use Features\Empleados\Domain\Exceptions\EmpleadoDuplicadoException;
use Features\Empleados\Domain\Repositories\EmpleadosRepositoryInterface;
use InvalidArgumentException;

final class CrearEmpleadoUseCase
{
    public function __construct(
        private readonly EmpleadosRepositoryInterface $repository,
    ) {}

    /**
     * @throws InvalidArgumentException
     * @throws RutInvalidoException
     * @throws EmpleadoDuplicadoException
     */
    public function execute(
        string $proyectoId,
        string $usuarioId,
        string $nombreCompleto,
        string $ocupacion,
        string $rut,
        string $telefono,
        string $telefonoEmergencia,
    ): Empleado {
        $nombreCompleto = trim($nombreCompleto);
        $ocupacion = trim($ocupacion);
        $telefono = trim($telefono);
        $telefonoEmergencia = trim($telefonoEmergencia);

        if ($nombreCompleto === '') {
            throw new InvalidArgumentException('El nombre del trabajador es obligatorio.');
        }

        if ($ocupacion === '') {
            throw new InvalidArgumentException('La ocupación del trabajador es obligatoria.');
        }

        if ($telefono === '') {
            throw new InvalidArgumentException('El teléfono del trabajador es obligatorio.');
        }

        if ($telefonoEmergencia === '') {
            throw new InvalidArgumentException('El teléfono de emergencia es obligatorio.');
        }

        $rutNormalizado = Rut::desde($rut)->valor();

        if ($this->repository->existeRut($proyectoId, $rutNormalizado)) {
            throw EmpleadoDuplicadoException::porqueRutYaExiste();
        }

        return $this->repository->crear($proyectoId, $usuarioId, [
            'nombre_completo' => $nombreCompleto,
            'ocupacion' => $ocupacion,
            'rut' => $rutNormalizado,
            'telefono' => $telefono,
            'telefono_emergencia' => $telefonoEmergencia,
        ]);
    }
}
