<?php

namespace Features\Acceso\Domain\Entities;

final class ResumenUnidadesActivas
{
    public function __construct(
        private readonly int $total,
        private readonly int $conResidentes,
        private readonly int $sinResidentes,
    ) {}

    public function total(): int
    {
        return $this->total;
    }

    public function conResidentes(): int
    {
        return $this->conResidentes;
    }

    public function sinResidentes(): int
    {
        return $this->sinResidentes;
    }
}
