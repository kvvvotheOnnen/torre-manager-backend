<?php

namespace Features\Reservas\Domain\Entities;

final class EspacioReservable
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly string $nombre,
        private readonly ?string $descripcion,
        private readonly int $capacidad,
        private readonly int $precioReferencia,
        private readonly bool $reservable,
        private readonly bool $requiereAprobacion,
        private readonly int $diasAnticipacion,
        private readonly ?string $imagen,
        private readonly array $atributos,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function descripcion(): ?string
    {
        return $this->descripcion;
    }

    public function capacidad(): int
    {
        return $this->capacidad;
    }

    public function precioReferencia(): int
    {
        return $this->precioReferencia;
    }

    public function reservable(): bool
    {
        return $this->reservable;
    }

    public function requiereAprobacion(): bool
    {
        return $this->requiereAprobacion;
    }

    public function diasAnticipacion(): int
    {
        return $this->diasAnticipacion;
    }

    public function imagen(): ?string
    {
        return $this->imagen;
    }

    /** @return array<string, mixed> */
    public function atributos(): array
    {
        return $this->atributos;
    }
}
