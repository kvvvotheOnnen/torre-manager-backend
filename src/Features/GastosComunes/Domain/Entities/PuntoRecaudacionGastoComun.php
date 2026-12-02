<?php

namespace Features\GastosComunes\Domain\Entities;

final class PuntoRecaudacionGastoComun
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
