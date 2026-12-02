<?php

namespace Features\GastosComunes\Domain\Entities;

final class TarifaClasificacionGastoComun
{
    public function __construct(
        private readonly ?string $clasificacionId,
        private readonly string $nombre,
        private readonly int $unidades,
        private readonly float $alicuota,
    ) {}

    public function clasificacionId(): ?string
    {
        return $this->clasificacionId;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function unidades(): int
    {
        return $this->unidades;
    }

    public function alicuota(): float
    {
        return $this->alicuota;
    }
}
