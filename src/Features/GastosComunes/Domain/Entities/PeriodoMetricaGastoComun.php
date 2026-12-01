<?php

namespace Features\GastosComunes\Domain\Entities;

final class PeriodoMetricaGastoComun
{
    public function __construct(
        private readonly string $periodo,
        private readonly string $nombre,
    ) {}

    public function periodo(): string
    {
        return $this->periodo;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }
}
