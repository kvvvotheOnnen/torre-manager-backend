<?php

namespace Features\Comunicados\Domain\Entities;

final class MetricasLectura
{
    public function __construct(
        private readonly int $totalUnidades,
        private readonly int $unidadesLeidas,
    ) {}

    public function totalUnidades(): int
    {
        return $this->totalUnidades;
    }

    public function unidadesLeidas(): int
    {
        return $this->unidadesLeidas;
    }

    public function porcentaje(): int
    {
        if ($this->totalUnidades === 0) {
            return 0;
        }

        return (int) round(($this->unidadesLeidas / $this->totalUnidades) * 100);
    }
}
