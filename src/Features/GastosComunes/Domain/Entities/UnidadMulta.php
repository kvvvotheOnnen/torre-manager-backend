<?php

namespace Features\GastosComunes\Domain\Entities;

final class UnidadMulta
{
    public function __construct(
        private readonly string $id,
        private readonly string $identificador,
        private readonly ?string $agrupacionNombre,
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

    public function etiqueta(): string
    {
        return $this->agrupacionNombre === null || $this->agrupacionNombre === ''
            ? $this->identificador
            : $this->agrupacionNombre.' · '.$this->identificador;
    }
}
