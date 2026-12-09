<?php

namespace Features\Reservas\Domain\Entities;

final class DiaCalendario
{
    public function __construct(
        private readonly string $fecha,
        private readonly EstadoDia $estado,
        private readonly bool $esPropia,
        private readonly ?Reserva $reserva,
        private readonly ?BloqueoReserva $bloqueo = null,
    ) {}

    public function fecha(): string
    {
        return $this->fecha;
    }

    public function estado(): EstadoDia
    {
        return $this->estado;
    }

    public function esPropia(): bool
    {
        return $this->esPropia;
    }

    public function reserva(): ?Reserva
    {
        return $this->reserva;
    }

    public function bloqueo(): ?BloqueoReserva
    {
        return $this->bloqueo;
    }
}
