<?php

namespace Features\Empleados\Domain\Entities;

final class Empleado
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly string $nombreCompleto,
        private readonly string $ocupacion,
        private readonly string $rut,
        private readonly string $telefono,
        private readonly string $telefonoEmergencia,
        private readonly ?int $sueldoBruto,
        private readonly string $creadoEn,
        private readonly string $actualizadoEn,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function nombreCompleto(): string
    {
        return $this->nombreCompleto;
    }

    public function ocupacion(): string
    {
        return $this->ocupacion;
    }

    public function rut(): string
    {
        return $this->rut;
    }

    public function telefono(): string
    {
        return $this->telefono;
    }

    public function telefonoEmergencia(): string
    {
        return $this->telefonoEmergencia;
    }

    public function sueldoBruto(): ?int
    {
        return $this->sueldoBruto;
    }

    public function creadoEn(): string
    {
        return $this->creadoEn;
    }

    public function actualizadoEn(): string
    {
        return $this->actualizadoEn;
    }
}
