<?php

namespace Features\Reservas\Domain\Entities;

final class CalendarioEspacio
{
    /** @param DiaCalendario[] $dias */
    public function __construct(
        private readonly EspacioReservable $espacio,
        private readonly int $anio,
        private readonly int $mes,
        private readonly array $dias,
    ) {}

    public function espacio(): EspacioReservable
    {
        return $this->espacio;
    }

    public function anio(): int
    {
        return $this->anio;
    }

    public function mes(): int
    {
        return $this->mes;
    }

    /** @return DiaCalendario[] */
    public function dias(): array
    {
        return $this->dias;
    }
}
