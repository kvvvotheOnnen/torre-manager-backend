<?php

namespace Features\Dashboard\Domain\Entities;

final class MetricasControlAccesoDashboard
{
    public function __construct(
        private readonly int $visitasEsperadasHoy,
        private readonly int $accesosAbiertos,
    ) {}

    public function visitasEsperadasHoy(): int
    {
        return $this->visitasEsperadasHoy;
    }

    public function accesosAbiertos(): int
    {
        return $this->accesosAbiertos;
    }
}
