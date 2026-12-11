<?php

namespace Features\Dashboard\Domain\Entities;

/** Recaudación de instalaciones extra (pagos de reservas) del mes en curso. */
final class MetricasRecaudacionReservasDashboard
{
    public function __construct(
        private readonly string $periodo,
        private readonly string $periodoNombre,
        private readonly int $montoRecaudado,
        private readonly int $pagos,
    ) {}

    public function periodo(): string
    {
        return $this->periodo;
    }

    public function periodoNombre(): string
    {
        return $this->periodoNombre;
    }

    public function montoRecaudado(): int
    {
        return $this->montoRecaudado;
    }

    public function pagos(): int
    {
        return $this->pagos;
    }
}
