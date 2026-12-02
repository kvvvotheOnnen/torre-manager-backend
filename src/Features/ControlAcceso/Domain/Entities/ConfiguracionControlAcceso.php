<?php

namespace Features\ControlAcceso\Domain\Entities;

final class ConfiguracionControlAcceso
{
    public function __construct(
        private readonly string $proyectoId,
        private readonly string $horaLimiteEstacionamientoVisita,
        private readonly int $minutosTolerancia,
        private readonly string $zonaHoraria,
    ) {}

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function horaLimiteEstacionamientoVisita(): string
    {
        return $this->horaLimiteEstacionamientoVisita;
    }

    public function minutosTolerancia(): int
    {
        return $this->minutosTolerancia;
    }

    public function zonaHoraria(): string
    {
        return $this->zonaHoraria;
    }
}
