<?php

namespace Features\ControlAcceso\Domain\Entities;

final class RegistroVehiculo
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly ?string $unidadPrincipalId,
        private readonly ?string $unidadIdentificador,
        private readonly ?string $visitaId,
        private readonly ?string $registroAccesoId,
        private readonly ?string $estacionamientoId,
        private readonly ?string $estacionamientoIdentificador,
        private readonly string $patente,
        private readonly TipoVehiculo $tipoVehiculo,
        private readonly string $entradaEn,
        private readonly ?string $salidaEn,
        private readonly ?string $vigenciaHasta,
        private readonly bool $vencido,
        private readonly ?string $registradoPorNombre,
        private readonly ?string $observaciones,
        private readonly ?string $creadoEn,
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

    public function unidadIdentificador(): ?string
    {
        return $this->unidadIdentificador;
    }

    public function visitaId(): ?string
    {
        return $this->visitaId;
    }

    public function registroAccesoId(): ?string
    {
        return $this->registroAccesoId;
    }

    public function estacionamientoId(): ?string
    {
        return $this->estacionamientoId;
    }

    public function estacionamientoIdentificador(): ?string
    {
        return $this->estacionamientoIdentificador;
    }

    public function patente(): string
    {
        return $this->patente;
    }

    public function tipoVehiculo(): TipoVehiculo
    {
        return $this->tipoVehiculo;
    }

    public function entradaEn(): string
    {
        return $this->entradaEn;
    }

    public function salidaEn(): ?string
    {
        return $this->salidaEn;
    }

    public function vigenciaHasta(): ?string
    {
        return $this->vigenciaHasta;
    }

    public function vencido(): bool
    {
        return $this->vencido;
    }

    public function registradoPorNombre(): ?string
    {
        return $this->registradoPorNombre;
    }

    public function observaciones(): ?string
    {
        return $this->observaciones;
    }

    public function creadoEn(): ?string
    {
        return $this->creadoEn;
    }

    public function estaDentro(): bool
    {
        return $this->salidaEn === null;
    }
}
