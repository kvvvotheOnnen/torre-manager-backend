<?php

namespace Features\GastosComunes\Domain\Entities;

final class CambioCampoGastoComun
{
    public function __construct(
        private readonly string $campo,
        private readonly string $etiqueta,
        private readonly mixed $antes,
        private readonly mixed $despues,
        private readonly string $formato,
    ) {}

    public function campo(): string
    {
        return $this->campo;
    }

    public function etiqueta(): string
    {
        return $this->etiqueta;
    }

    public function antes(): mixed
    {
        return $this->antes;
    }

    public function despues(): mixed
    {
        return $this->despues;
    }

    public function formato(): string
    {
        return $this->formato;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'campo' => $this->campo,
            'etiqueta' => $this->etiqueta,
            'antes' => $this->antes,
            'despues' => $this->despues,
            'formato' => $this->formato,
        ];
    }
}
