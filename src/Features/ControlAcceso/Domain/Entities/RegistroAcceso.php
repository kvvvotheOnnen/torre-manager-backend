<?php

namespace Features\ControlAcceso\Domain\Entities;

final class RegistroAcceso
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly ?string $visitaId,
        private readonly ?string $unidadPrincipalId,
        private readonly ?string $unidadIdentificador,
        private readonly ?string $usuarioResidenteId,
        private readonly TipoPersona $tipoPersona,
        private readonly string $nombre,
        private readonly ?string $documento,
        private readonly TipoMovimiento $tipoMovimiento,
        private readonly ?string $registroEntradaId,
        private readonly string $ocurridoAt,
        private readonly ?string $registradoPorNombre,
        private readonly ?string $observaciones,
        private readonly ?string $salidaEn,
        private readonly ?RegistroVehiculo $vehiculo,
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

    public function visitaId(): ?string
    {
        return $this->visitaId;
    }

    public function unidadPrincipalId(): ?string
    {
        return $this->unidadPrincipalId;
    }

    public function unidadIdentificador(): ?string
    {
        return $this->unidadIdentificador;
    }

    public function usuarioResidenteId(): ?string
    {
        return $this->usuarioResidenteId;
    }

    public function tipoPersona(): TipoPersona
    {
        return $this->tipoPersona;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function documento(): ?string
    {
        return $this->documento;
    }

    public function tipoMovimiento(): TipoMovimiento
    {
        return $this->tipoMovimiento;
    }

    public function registroEntradaId(): ?string
    {
        return $this->registroEntradaId;
    }

    public function ocurridoAt(): string
    {
        return $this->ocurridoAt;
    }

    public function registradoPorNombre(): ?string
    {
        return $this->registradoPorNombre;
    }

    public function observaciones(): ?string
    {
        return $this->observaciones;
    }

    public function salidaEn(): ?string
    {
        return $this->salidaEn;
    }

    public function vehiculo(): ?RegistroVehiculo
    {
        return $this->vehiculo;
    }

    public function creadoEn(): ?string
    {
        return $this->creadoEn;
    }

    public function esEntrada(): bool
    {
        return $this->tipoMovimiento === TipoMovimiento::Entrada;
    }

    public function estaDentro(): bool
    {
        return $this->esEntrada() && $this->salidaEn === null;
    }
}
