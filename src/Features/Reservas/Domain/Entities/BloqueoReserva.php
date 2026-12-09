<?php

namespace Features\Reservas\Domain\Entities;

final class BloqueoReserva
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly string $espacioId,
        private readonly string $espacioNombre,
        private readonly string $fecha,
        private readonly string $motivo,
        private readonly bool $activo,
        private readonly ?string $creadoPorNombre,
        private readonly ?string $creadoEn,
        private readonly ?string $desbloqueadoPorNombre,
        private readonly ?string $desbloqueadoEn,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function espacioId(): string
    {
        return $this->espacioId;
    }

    public function espacioNombre(): string
    {
        return $this->espacioNombre;
    }

    public function fecha(): string
    {
        return $this->fecha;
    }

    public function motivo(): string
    {
        return $this->motivo;
    }

    public function activo(): bool
    {
        return $this->activo;
    }

    public function creadoPorNombre(): ?string
    {
        return $this->creadoPorNombre;
    }

    public function creadoEn(): ?string
    {
        return $this->creadoEn;
    }

    public function desbloqueadoPorNombre(): ?string
    {
        return $this->desbloqueadoPorNombre;
    }

    public function desbloqueadoEn(): ?string
    {
        return $this->desbloqueadoEn;
    }
}
