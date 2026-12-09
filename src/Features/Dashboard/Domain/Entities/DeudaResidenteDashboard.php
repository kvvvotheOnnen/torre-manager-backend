<?php

namespace Features\Dashboard\Domain\Entities;

final class DeudaResidenteDashboard
{
    public function __construct(
        private readonly int $totalPendiente,
    ) {}

    public function totalPendiente(): int
    {
        return $this->totalPendiente;
    }

    public function tieneDeuda(): bool
    {
        return $this->totalPendiente > 0;
    }
}
