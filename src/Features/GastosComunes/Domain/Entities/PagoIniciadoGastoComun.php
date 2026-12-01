<?php

namespace Features\GastosComunes\Domain\Entities;

final class PagoIniciadoGastoComun
{
    public function __construct(
        private readonly string $pagoId,
        private readonly string $token,
        private readonly string $urlWebpay,
        private readonly int $monto,
    ) {}

    public function pagoId(): string
    {
        return $this->pagoId;
    }

    public function token(): string
    {
        return $this->token;
    }

    public function urlWebpay(): string
    {
        return $this->urlWebpay;
    }

    public function monto(): int
    {
        return $this->monto;
    }
}
