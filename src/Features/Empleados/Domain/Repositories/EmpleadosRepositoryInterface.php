<?php

namespace Features\Empleados\Domain\Repositories;

use Features\Empleados\Domain\Entities\Empleado;
use Features\Empleados\Domain\Entities\EmpleadoHistorial;

interface EmpleadosRepositoryInterface
{
    /** @return Empleado[] */
    public function listar(string $proyectoId): array;

    public function obtener(string $id, string $proyectoId): Empleado;

    /**
     * @param  array{nombre_completo: string, ocupacion: string, rut: string, telefono: string, telefono_emergencia: string}  $datos
     */
    public function crear(string $proyectoId, string $usuarioId, array $datos): Empleado;

    public function actualizarSueldo(
        string $id,
        string $proyectoId,
        string $usuarioId,
        int $sueldoBruto,
    ): Empleado;

    public function eliminar(string $id, string $proyectoId, string $usuarioId): void;

    /** @return EmpleadoHistorial[] */
    public function listarHistorial(string $proyectoId, int $limite = 100): array;

    public function existeRut(string $proyectoId, string $rut): bool;
}
