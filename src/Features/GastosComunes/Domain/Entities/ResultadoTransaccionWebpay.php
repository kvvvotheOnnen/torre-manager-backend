<?php

namespace Features\GastosComunes\Domain\Entities;

final class ResultadoTransaccionWebpay
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        private readonly bool $aprobado,
        private readonly int $responseCode,
        private readonly ?string $estadoTransbank,
        private readonly int $monto,
        private readonly ?string $buyOrder,
        private readonly ?string $sessionId,
        private readonly ?string $authorizationCode,
        private readonly ?string $paymentTypeCode,
        private readonly ?int $installmentsNumber,
        private readonly ?string $cardLast4,
        private readonly ?string $vci,
        private readonly ?string $transaccionEn,
        private readonly array $payload = [],
    ) {}

    public function aprobado(): bool
    {
        return $this->aprobado;
    }

    public function responseCode(): int
    {
        return $this->responseCode;
    }

    public function estadoTransbank(): ?string
    {
        return $this->estadoTransbank;
    }

    public function monto(): int
    {
        return $this->monto;
    }

    public function buyOrder(): ?string
    {
        return $this->buyOrder;
    }

    public function sessionId(): ?string
    {
        return $this->sessionId;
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

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return $this->payload;
    }
}
