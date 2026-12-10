<?php

namespace Features\Acceso\Domain\Entities;

use Features\Auth\Domain\Entities\Rol;

final class ResidenteSinUnidad
{
    public function __construct(
        private readonly string $usuarioId,
        private readonly string $nombre,
        private readonly string $email,
        private readonly ?string $rut,
        private readonly string $rol,
    ) {}

    public function usuarioId(): string
    {
        return $this->usuarioId;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function rut(): ?string
    {
        return $this->rut;
    }

    public function rol(): string
    {
        return $this->rol;
    }

    public function rolLegible(): string
    {
        return match ($this->rol) {
            Rol::Propietario->value => 'Propietario',
            Rol::Residente->value => 'Residente',
            default => $this->rol,
        };
    }
}
