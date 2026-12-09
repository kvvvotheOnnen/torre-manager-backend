<?php

namespace Features\GastosComunes\Domain\Entities;

final class PagoGastoComun
{
    public function __construct(
        private readonly string $id,
        private readonly string $boletaId,
        private readonly string $periodo,
        private readonly string $periodoNombre,
        private readonly string $unidadPrincipalId,
        private readonly string $unidadIdentificador,
        private readonly ?string $agrupacionNombre,
        private readonly ?string $usuarioId,
        private readonly ?string $usuarioNombre,
        private readonly int $monto,
        private readonly bool $incluyeMultas,
        private readonly int $montoMultas,
        private readonly EstadoPagoGastoComun $estado,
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

    public function boletaId(): string
    {
        return $this->boletaId;
    }

    public function periodo(): string
    {
        return $this->periodo;
    }

    public function periodoNombre(): string
    {
        return $this->periodoNombre;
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

    public function usuarioId(): ?string
    {
        return $this->usuarioId;
    }

    public function usuarioNombre(): ?string
    {
        return $this->usuarioNombre;
    }

    public function monto(): int
    {
        return $this->monto;
    }

    public function incluyeMultas(): bool
    {
        return $this->incluyeMultas;
    }

    public function montoMultas(): int
    {
        return $this->montoMultas;
    }

    public function estado(): EstadoPagoGastoComun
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
