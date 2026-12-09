<?php

namespace Features\GastosComunes\Domain\Entities;

final class MultaGastoComun
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly string $unidadPrincipalId,
        private readonly string $unidadIdentificador,
        private readonly ?string $agrupacionNombre,
        private readonly int $monto,
        private readonly string $motivo,
        private readonly EstadoMultaGastoComun $estado,
        private readonly ?string $creadoPorNombre,
        private readonly string $creadoEn,
        private readonly ?string $eliminadaPorNombre,
        private readonly ?string $eliminadaEn,
        private readonly ?string $pagadaEn,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function unidadPrincipalId(): string
    {
        return $this->unidadPrincipalId;
    }

    public function unidadIdentificador(): string
    {
        return $this->unidadIdentificador;
    }

    public function agrupacionNombre(): ?string
    {
        return $this->agrupacionNombre;
    }

    public function monto(): int
    {
        return $this->monto;
    }

    public function motivo(): string
    {
        return $this->motivo;
    }

    public function estado(): EstadoMultaGastoComun
    {
        return $this->estado;
    }

    public function creadoPorNombre(): ?string
    {
        return $this->creadoPorNombre;
    }

    public function creadoEn(): string
    {
        return $this->creadoEn;
    }

    public function eliminadaPorNombre(): ?string
    {
        return $this->eliminadaPorNombre;
    }

    public function eliminadaEn(): ?string
    {
        return $this->eliminadaEn;
    }

    public function pagadaEn(): ?string
    {
        return $this->pagadaEn;
    }
}
