<?php

namespace Features\ControlAcceso\Domain\Entities;

final class Visita
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly string $unidadPrincipalId,
        private readonly string $unidadIdentificador,
        private readonly ?string $usuarioId,
        private readonly ?string $usuarioNombre,
        private readonly string $creadoPor,
        private readonly OrigenVisita $origen,
        private readonly string $nombreVisitante,
        private readonly ?string $documento,
        private readonly ?string $telefono,
        private readonly int $cantidadPersonas,
        private readonly string $fecha,
        private readonly string $horaDesde,
        private readonly string $horaHasta,
        private readonly bool $requiereEstacionamiento,
        private readonly ?string $patente,
        private readonly ?string $notas,
        private readonly EstadoVisita $estado,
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

    public function unidadPrincipalId(): string
    {
        return $this->unidadPrincipalId;
    }

    public function unidadIdentificador(): string
    {
        return $this->unidadIdentificador;
    }

    public function usuarioId(): ?string
    {
        return $this->usuarioId;
    }

    public function usuarioNombre(): ?string
    {
        return $this->usuarioNombre;
    }

    public function creadoPor(): string
    {
        return $this->creadoPor;
    }

    public function origen(): OrigenVisita
    {
        return $this->origen;
    }

    public function nombreVisitante(): string
    {
        return $this->nombreVisitante;
    }

    public function documento(): ?string
    {
        return $this->documento;
    }

    public function telefono(): ?string
    {
        return $this->telefono;
    }

    public function cantidadPersonas(): int
    {
        return $this->cantidadPersonas;
    }

    public function fecha(): string
    {
        return $this->fecha;
    }

    public function horaDesde(): string
    {
        return $this->horaDesde;
    }

    public function horaHasta(): string
    {
        return $this->horaHasta;
    }

    public function requiereEstacionamiento(): bool
    {
        return $this->requiereEstacionamiento;
    }

    public function patente(): ?string
    {
        return $this->patente;
    }

    public function notas(): ?string
    {
        return $this->notas;
    }

    public function estado(): EstadoVisita
    {
        return $this->estado;
    }

    public function creadoEn(): ?string
    {
        return $this->creadoEn;
    }

    public function esDeUsuario(string $usuarioId): bool
    {
        return $this->usuarioId === $usuarioId;
    }

    public function puedeCancelar(): bool
    {
        return $this->estado->puedeCancelar();
    }

    public function conEstado(EstadoVisita $estado): self
    {
        return new self(
            id: $this->id,
            proyectoId: $this->proyectoId,
            unidadPrincipalId: $this->unidadPrincipalId,
            unidadIdentificador: $this->unidadIdentificador,
            usuarioId: $this->usuarioId,
            usuarioNombre: $this->usuarioNombre,
            creadoPor: $this->creadoPor,
            origen: $this->origen,
            nombreVisitante: $this->nombreVisitante,
            documento: $this->documento,
            telefono: $this->telefono,
            cantidadPersonas: $this->cantidadPersonas,
            fecha: $this->fecha,
            horaDesde: $this->horaDesde,
            horaHasta: $this->horaHasta,
            requiereEstacionamiento: $this->requiereEstacionamiento,
            patente: $this->patente,
            notas: $this->notas,
            estado: $estado,
            creadoEn: $this->creadoEn,
        );
    }
}
