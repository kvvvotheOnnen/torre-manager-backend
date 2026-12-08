<?php

namespace Features\Dashboard\Domain\Entities;

final class MetricasUnidadesDashboard
{
    public function __construct(
        private readonly int $total,
        private readonly int $conResidentes,
        private readonly int $sinResidentes,
    ) {}

    public function total(): int
    {
        return $this->total;
    }

    public function conResidentes(): int
    {
        return $this->conResidentes;
    }

    public function sinResidentes(): int
    {
        return $this->sinResidentes;
    }
}
