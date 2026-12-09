<?php

namespace Features\Dashboard\Domain\Entities;

final class VotacionResumenDashboard
{
    public function __construct(
        private readonly string $id,
        private readonly string $titulo,
        private readonly string $fechaFin,
        private readonly EstadoVisualVotacion $estadoVisual,
        private readonly int $diasRestantes,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function titulo(): string
    {
        return $this->titulo;
    }

    public function fechaFin(): string
    {
        return $this->fechaFin;
    }

    public function estadoVisual(): EstadoVisualVotacion
    {
        return $this->estadoVisual;
    }

    public function diasRestantes(): int
    {
        return $this->diasRestantes;
    }
}
