<?php

namespace Features\GastosComunes\Domain\Contracts;

use Features\GastosComunes\Domain\Entities\ResultadoTransaccionWebpay;
use Features\GastosComunes\Domain\Entities\TransaccionWebpayIniciada;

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
