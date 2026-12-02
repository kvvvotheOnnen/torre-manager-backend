<?php

namespace Features\ControlAcceso\Domain\Entities;

final class UnidadConOcupantes
{
    /**
     * @param  Estacionamiento[]  $estacionamientos
     */
    public function __construct(
        private readonly string $id,
        private readonly string $identificador,
        private readonly ?string $agrupacionNombre,
        private readonly ?string $propietarioId,
        private readonly ?string $propietarioNombre,
        private readonly ?string $ocupanteId,
        private readonly ?string $ocupanteNombre,
        private readonly ?string $ocupanteTipo,
        private readonly array $estacionamientos,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function identificador(): string
    {
        return $this->identificador;
    }

    public function agrupacionNombre(): ?string
    {
        return $this->agrupacionNombre;
    }

    public function propietarioId(): ?string
    {
        return $this->propietarioId;
    }

    public function propietarioNombre(): ?string
    {
        return $this->propietarioNombre;
    }

    public function ocupanteId(): ?string
    {
        return $this->ocupanteId;
    }

    public function ocupanteNombre(): ?string
    {
        return $this->ocupanteNombre;
    }

    public function ocupanteTipo(): ?string
    {
        return $this->ocupanteTipo;
    }

    /** @return Estacionamiento[] */
    public function estacionamientos(): array
    {
        return $this->estacionamientos;
    }
}
