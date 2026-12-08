<?php

namespace Features\Dashboard\Domain\Entities;

final class MetricasGastosComunesDashboard
{
    public function __construct(
        private readonly ?string $periodo,
        private readonly ?string $periodoNombre,
        private readonly int $totalUnidades,
        private readonly int $unidadesPagadas,
        private readonly float $porcentajePagado,
        private readonly int $montoRecaudado,
        private readonly int $montoEmitido,
        private readonly int $montoGastosOrdinarios,
    ) {}

    public function periodo(): ?string
    {
        return $this->periodo;
    }

    public function periodoNombre(): ?string
    {
        return $this->periodoNombre;
    }

    public function totalUnidades(): int
    {
        return $this->totalUnidades;
    }

    public function unidadesPagadas(): int
    {
        return $this->unidadesPagadas;
    }

    public function porcentajePagado(): float
    {
        return $this->porcentajePagado;
    }

    public function montoRecaudado(): int
    {
        return $this->montoRecaudado;
    }

    public function montoEmitido(): int
    {
        return $this->montoEmitido;
    }

    public function montoGastosOrdinarios(): int
    {
        return $this->montoGastosOrdinarios;
    }
}
