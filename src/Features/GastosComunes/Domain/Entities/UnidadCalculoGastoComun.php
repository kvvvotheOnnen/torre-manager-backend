<?php

namespace Features\GastosComunes\Domain\Entities;

final class UnidadCalculoGastoComun
{
    public function __construct(
        private readonly string $unidadPrincipalId,
        private readonly string $identificador,
        private readonly ?string $agrupacionNombre,
        private readonly ?string $clasificacionId,
        private readonly string $clasificacionNombre,
        private readonly float $alicuota,
    ) {}

    public function unidadPrincipalId(): string
    {
        return $this->unidadPrincipalId;
    }

    public function identificador(): string
    {
        return $this->identificador;
    }

    public function agrupacionNombre(): ?string
    {
        return $this->agrupacionNombre;
    }

    public function clasificacionId(): ?string
    {
        return $this->clasificacionId;
    }

    public function clasificacionNombre(): string
    {
        return $this->clasificacionNombre;
    }

    public function alicuota(): float
    {
        return $this->alicuota;
    }
}
