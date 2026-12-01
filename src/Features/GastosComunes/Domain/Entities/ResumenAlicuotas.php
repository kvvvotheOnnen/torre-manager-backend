<?php

namespace Features\GastosComunes\Domain\Entities;

final class ResumenAlicuotas
{
    public function __construct(
        private readonly float $total,
        private readonly bool $valido,
    ) {}

    public function total(): float
    {
        return $this->total;
    }

    public function valido(): bool
    {
        return $this->valido;
    }
}
