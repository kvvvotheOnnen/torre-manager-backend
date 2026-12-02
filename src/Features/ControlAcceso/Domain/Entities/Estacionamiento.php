<?php

namespace Features\ControlAcceso\Domain\Entities;

final class Estacionamiento
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly ?string $unidadPrincipalId,
        private readonly string $identificador,
        private readonly ?string $asignacion,
        private readonly bool $ocupado,
        private readonly ?string $patente,
        private readonly ?string $entradaEn,
        private readonly ?string $vigenciaHasta,
        private readonly bool $vencido,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function unidadPrincipalId(): ?string
    {
        return $this->unidadPrincipalId;
    }

    public function identificador(): string
    {
        return $this->identificador;
    }

    public function asignacion(): ?string
    {
        return $this->asignacion;
    }

    public function ocupado(): bool
    {
        return $this->ocupado;
    }

    public function patente(): ?string
    {
        return $this->patente;
    }

    public function entradaEn(): ?string
    {
        return $this->entradaEn;
    }

    public function vigenciaHasta(): ?string
    {
        return $this->vigenciaHasta;
    }

    public function vencido(): bool
    {
        return $this->vencido;
    }

    public function esDeVisita(): bool
    {
        return $this->asignacion === 'visita';
    }

    public function disponible(): bool
    {
        return ! $this->ocupado;
    }
}
