<?php

namespace Features\Conserjes\Domain\Entities;

final class Conserje
{
    public function __construct(
        private readonly string $usuarioId,
        private readonly string $nombre,
        private readonly string $correo,
        private readonly ?string $rut,
        private readonly string $estado,
    ) {}

    public function usuarioId(): string
    {
        return $this->usuarioId;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function correo(): string
    {
        return $this->correo;
    }

    public function rut(): ?string
    {
        return $this->rut;
    }

    public function estado(): string
    {
        return $this->estado;
    }

    public function estaActivo(): bool
    {
        return $this->estado === 'activo';
    }
}
