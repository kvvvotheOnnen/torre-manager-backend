<?php

namespace Features\Dashboard\Domain\Entities;

final class MetricasVotacionesDashboard
{
    public function __construct(
        private readonly int $activas,
        private readonly int $programadas,
        private readonly int $cerradas,
        private readonly int $totalVotos,
    ) {}

    public function activas(): int
    {
        return $this->activas;
    }

    public function programadas(): int
    {
        return $this->programadas;
    }

    public function cerradas(): int
    {
        return $this->cerradas;
    }

    public function totalVotos(): int
    {
        return $this->totalVotos;
    }
}
