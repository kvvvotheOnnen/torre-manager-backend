<?php

namespace Features\Empleados\Domain\Entities;

final class EmpleadoHistorial
{
    public function __construct(
        private readonly string $id,
        private readonly ?string $empleadoId,
        private readonly string $empleadoNombre,
        private readonly string $empleadoRut,
        private readonly TipoAccionEmpleado $accion,
        private readonly ?int $sueldoAnterior,
        private readonly ?int $sueldoNuevo,
        private readonly ?string $usuarioNombre,
        private readonly string $creadoEn,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function empleadoId(): ?string
    {
        return $this->empleadoId;
    }

    public function empleadoNombre(): string
    {
        return $this->empleadoNombre;
    }

    public function empleadoRut(): string
    {
        return $this->empleadoRut;
    }

    public function accion(): TipoAccionEmpleado
    {
        return $this->accion;
    }

    public function sueldoAnterior(): ?int
    {
        return $this->sueldoAnterior;
    }

    public function sueldoNuevo(): ?int
    {
        return $this->sueldoNuevo;
    }

    public function usuarioNombre(): ?string
    {
        return $this->usuarioNombre;
    }

    public function creadoEn(): string
    {
        return $this->creadoEn;
    }
}
