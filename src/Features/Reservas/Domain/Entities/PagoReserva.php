<?php

namespace Features\Reservas\Domain\Entities;

final class PagoReserva
{
    public function __construct(
        private readonly string $id,
        private readonly string $reservaId,
        private readonly string $proyectoId,
        private readonly ?string $usuarioId,
        private readonly int $monto,
        private readonly EstadoPagoReserva $estado,
        private readonly ?int $responseCode,
        private readonly ?string $estadoTransbank,
        private readonly ?string $authorizationCode,
        private readonly ?string $paymentTypeCode,
        private readonly ?int $installmentsNumber,
        private readonly ?string $cardLast4,
        private readonly ?string $vci,
        private readonly ?string $transaccionEn,
        private readonly ?string $pagadoEn,
        private readonly string $creadoEn,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function reservaId(): string
    {
        return $this->reservaId;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function usuarioId(): ?string
    {
        return $this->usuarioId;
    }

    public function monto(): int
    {
        return $this->monto;
    }

    public function estado(): EstadoPagoReserva
    {
        return $this->estado;
    }

    public function responseCode(): ?int
    {
        return $this->responseCode;
    }

    public function estadoTransbank(): ?string
    {
        return $this->estadoTransbank;
    }

    public function authorizationCode(): ?string
    {
        return $this->authorizationCode;
    }

    public function paymentTypeCode(): ?string
    {
        return $this->paymentTypeCode;
    }

    public function installmentsNumber(): ?int
    {
        return $this->installmentsNumber;
    }

    public function cardLast4(): ?string
    {
        return $this->cardLast4;
    }

    public function vci(): ?string
    {
        return $this->vci;
    }

    public function transaccionEn(): ?string
    {
        return $this->transaccionEn;
    }

    public function pagadoEn(): ?string
    {
        return $this->pagadoEn;
    }

    public function creadoEn(): string
    {
        return $this->creadoEn;
    }
}
