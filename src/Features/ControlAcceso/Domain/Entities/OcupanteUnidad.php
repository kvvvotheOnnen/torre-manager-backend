<?php

namespace Features\ControlAcceso\Domain\Entities;

/**
 * Persona que hoy puede entrar como residente/propietario de una unidad.
 *
 * Se construye desde los contextos de vínculo de Acceso para no duplicar
 * consultas de propiedad en el módulo de control de acceso.
 */
final class OcupanteUnidad
{
    public function __construct(
        private readonly string $usuarioId,
        private readonly string $nombre,
        private readonly string $tipoVinculo,
    ) {}

    public function usuarioId(): string
    {
        return $this->usuarioId;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function tipoVinculo(): string
    {
        return $this->tipoVinculo;
    }
}
