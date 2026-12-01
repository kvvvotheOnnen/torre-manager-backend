<?php

namespace Features\GastosComunes\Domain\Entities;

final class CalculoGastoComun
{
    public function __construct(
        private readonly int $cobroOrdinario,
        private readonly int $cobroExtraordinario,
        private readonly int $cobroFondoReserva,
        private readonly int $totalMes,
        private readonly int $totalAPagar,
    ) {}

    public function cobroOrdinario(): int
    {
        return $this->cobroOrdinario;
    }

    public function cobroExtraordinario(): int
    {
        return $this->cobroExtraordinario;
    }

    public function cobroFondoReserva(): int
    {
        return $this->cobroFondoReserva;
    }

    public function totalMes(): int
    {
        return $this->totalMes;
    }

    public function totalAPagar(): int
    {
        return $this->totalAPagar;
    }
}
