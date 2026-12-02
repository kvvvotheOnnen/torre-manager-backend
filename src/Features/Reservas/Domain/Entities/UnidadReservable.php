<?php

namespace Features\Reservas\Domain\Entities;

final class UnidadReservable
{
    public function __construct(
        private readonly string $id,
        private readonly string $identificador,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function identificador(): string
    {
        return $this->identificador;
    }
}
