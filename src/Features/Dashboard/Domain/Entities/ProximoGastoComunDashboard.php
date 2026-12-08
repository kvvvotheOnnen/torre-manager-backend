<?php

namespace Features\Dashboard\Domain\Entities;

final class ProximoGastoComunDashboard
{
    public function __construct(
        private readonly string $periodo,
        private readonly string $periodoNombre,
        private readonly ?string $fechaGeneracion,
        private readonly int $monto,
    ) {}

    public function periodo(): string
    {
        return $this->periodo;
    }

    public function periodoNombre(): string
    {
        return $this->periodoNombre;
    }

    public function fechaGeneracion(): ?string
    {
        return $this->fechaGeneracion;
    }

    public function monto(): int
    {
        return $this->monto;
    }
}
