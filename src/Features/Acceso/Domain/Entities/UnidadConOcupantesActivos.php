<?php

namespace Features\Acceso\Domain\Entities;

final class UnidadConOcupantesActivos
{
    /**
     * @param  VinculoUnidad[]  $ocupantes
     */
    public function __construct(
        private readonly string $id,
        private readonly string $identificador,
        private readonly ?string $agrupacionNombre,
        private readonly ?VinculoUnidad $propietario,
        private readonly array $ocupantes,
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

    public function propietario(): ?VinculoUnidad
    {
        return $this->propietario;
    }

    /** @return VinculoUnidad[] */
    public function ocupantes(): array
    {
        return $this->ocupantes;
    }

    public function disponible(): bool
    {
        return $this->ocupantes === [];
    }
}
