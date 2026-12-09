<?php

namespace Features\Pagos\Domain\Contracts;

use Features\Pagos\Domain\Entities\ResultadoTransaccionWebpay;
use Features\Pagos\Domain\Entities\TransaccionWebpayIniciada;

interface PasarelaWebpay
{
    public function iniciar(
        string $buyOrder,
        string $sessionId,
        int $monto,
        string $returnUrl,
    ): TransaccionWebpayIniciada;

    public function confirmar(string $token): ResultadoTransaccionWebpay;
}
