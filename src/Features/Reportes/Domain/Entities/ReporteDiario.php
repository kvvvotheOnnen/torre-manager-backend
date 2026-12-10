<?php

namespace Features\Reportes\Domain\Entities;

final class ReporteDiario
{
    public function __construct(
        private readonly ?string $id,
        private readonly string $proyectoId,
        private readonly string $fecha,
        private readonly EstadoReporteDiario $estado,
        private readonly ?string $origen,
        private readonly ?string $ruta,
        private readonly ?int $tamano,
        private readonly ?string $generadoEn,
        private readonly ?string $error,
    ) {}

    public function id(): ?string
    {
        return $this->id;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function fecha(): string
    {
        return $this->fecha;
    }

    public function estado(): EstadoReporteDiario
    {
        return $this->estado;
    }

    public function origen(): ?string
    {
        return $this->origen;
    }

    public function ruta(): ?string
    {
        return $this->ruta;
    }

    public function tamano(): ?int
    {
        return $this->tamano;
    }

    public function generadoEn(): ?string
    {
        return $this->generadoEn;
    }

    public function error(): ?string
    {
        return $this->error;
    }
}
