<?php

namespace Features\Votaciones\Domain\Entities;

final class ResultadoOpcion
{
    public function __construct(
        private readonly string $opcionId,
        private readonly string $etiqueta,
        private readonly int $votos,
        private readonly int $totalVotos,
    ) {}

    public function opcionId(): string
    {
        return $this->opcionId;
    }

    public function etiqueta(): string
    {
        return $this->etiqueta;
    }

    public function votos(): int
    {
        return $this->votos;
    }

    public function porcentaje(): float
    {
        if ($this->totalVotos === 0) {
            return 0.0;
        }

        return round($this->votos / $this->totalVotos * 100, 1);
    }
}
