<?php

namespace Features\Reservas\Domain\Entities;

/** Total recaudado por pagos de reservas aprobados en un mes calendario. */
final class ResumenRecaudacionReservas
{
    public function __construct(
        private readonly string $periodo,
        private readonly string $periodoNombre,
        private readonly int $montoRecaudado,
        private readonly int $pagos,
    ) {}

    /** Mes en formato `YYYY-MM`. */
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
