<?php

namespace Features\Votaciones\Domain\Entities;

final class OpcionVotacion
{
    public function __construct(
        private readonly string $id,
        private readonly string $etiqueta,
        private readonly int $orden,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function etiqueta(): string
    {
        return $this->etiqueta;
    }

    public function orden(): int
    {
        return $this->orden;
    }
}
