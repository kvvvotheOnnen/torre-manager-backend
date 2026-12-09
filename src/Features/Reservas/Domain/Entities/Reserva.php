<?php

namespace Features\Reservas\Domain\Entities;

final class Reserva
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly string $espacioId,
        private readonly string $espacioNombre,
        private readonly string $unidadPrincipalId,
        private readonly string $unidadIdentificador,
        private readonly string $usuarioId,
        private readonly string $solicitanteNombre,
        private readonly string $fecha,
        private readonly int $cantidadPersonas,
        private readonly string $motivo,
        private readonly string $nombreResponsable,
        private readonly bool $aceptaTerminos,
        private readonly string $terminosVersion,
        private readonly EstadoReserva $estado,
        private readonly ?int $monto,
        private readonly ?EstadoPagoReserva $estadoPago,
        private readonly ?string $pagoExpiraEn,
        private readonly ?string $pagadoEn,
        private readonly ?int $precioReferencia,
        private readonly ?string $motivoRechazo,
        private readonly ?string $decididoPorNombre,
        private readonly ?string $decididoEn,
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

    public function espacioId(): string
    {
        return $this->espacioId;
    }

    public function espacioNombre(): string
    {
        return $this->espacioNombre;
    }

    public function unidadPrincipalId(): string
    {
        return $this->unidadPrincipalId;
    }

    public function unidadIdentificador(): string
    {
        return $this->unidadIdentificador;
    }

    public function usuarioId(): string
    {
        return $this->usuarioId;
    }

    public function solicitanteNombre(): string
    {
        return $this->solicitanteNombre;
    }

    public function fecha(): string
    {
        return $this->fecha;
    }

    public function cantidadPersonas(): int
    {
        return $this->cantidadPersonas;
    }

    public function motivo(): string
    {
        return $this->motivo;
    }

    public function nombreResponsable(): string
    {
        return $this->nombreResponsable;
    }

    public function aceptaTerminos(): bool
    {
        return $this->aceptaTerminos;
    }

    public function terminosVersion(): string
    {
        return $this->terminosVersion;
    }

    public function estado(): EstadoReserva
    {
        return $this->estado;
    }

    public function monto(): ?int
    {
        return $this->monto;
    }

    public function estadoPago(): ?EstadoPagoReserva
    {
        return $this->estadoPago;
    }

    public function pagoExpiraEn(): ?string
    {
        return $this->pagoExpiraEn;
    }

    public function pagadoEn(): ?string
    {
        return $this->pagadoEn;
    }

    public function precioReferencia(): ?int
    {
        return $this->precioReferencia;
    }

    public function requierePago(): bool
    {
        return ($this->monto ?? 0) > 0;
    }

    public function estaPagada(): bool
    {
        return $this->estadoPago === EstadoPagoReserva::Aprobado;
    }

    public function puedePagar(): bool
    {
        return $this->estado === EstadoReserva::Aprobada
            && $this->requierePago()
            && ! $this->estaPagada()
            && ($this->estadoPago?->permitePago() ?? false);
    }

    public function pagoVencido(string $ahora): bool
    {
        return $this->pagoExpiraEn !== null && $this->pagoExpiraEn <= $ahora;
    }

    public function motivoRechazo(): ?string
    {
        return $this->motivoRechazo;
    }

    public function decididoPorNombre(): ?string
    {
        return $this->decididoPorNombre;
    }

    public function decididoEn(): ?string
    {
        return $this->decididoEn;
    }

    public function creadoEn(): ?string
    {
        return $this->creadoEn;
    }

    public function esDeUsuario(string $usuarioId): bool
    {
        return $this->usuarioId === $usuarioId;
    }
}
