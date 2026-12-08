<?php

namespace Features\Dashboard\Domain\Entities;

final class NoticiaResumenDashboard
{
    public function __construct(
        private readonly string $id,
        private readonly string $titulo,
        private readonly ?string $creadoEn,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function titulo(): string
    {
        return $this->titulo;
    }

    public function creadoEn(): ?string
    {
        return $this->creadoEn;
    }
}
