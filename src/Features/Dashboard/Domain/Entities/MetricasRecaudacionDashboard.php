<?php

namespace Features\Dashboard\Domain\Entities;

final class MetricasRecaudacionDashboard
{
    public function __construct(
        private readonly string $periodo,
        private readonly string $nombre,
        private readonly int $montoRecaudado,
        private readonly int $unidadesPagadas,
        private readonly int $totalUnidades,
    ) {}

    public function periodo(): string
    {
        return $this->periodo;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function montoRecaudado(): int
    {
        return $this->montoRecaudado;
    }

    public function unidadesPagadas(): int
    {
        return $this->unidadesPagadas;
    }

    public function totalUnidades(): int
    {
        return $this->totalUnidades;
    }
}
