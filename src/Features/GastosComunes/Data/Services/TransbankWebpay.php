<?php

namespace Features\GastosComunes\Data\Services;

use Features\GastosComunes\Domain\Contracts\PasarelaWebpay;
use Features\GastosComunes\Domain\Entities\ResultadoTransaccionWebpay;
use Features\GastosComunes\Domain\Entities\TransaccionWebpayIniciada;
use Features\GastosComunes\Domain\Exceptions\PasarelaWebpayNoConfiguradaException;
use Transbank\Webpay\Options;
use Transbank\Webpay\WebpayPlus\Transaction;

final class TransbankWebpay implements PasarelaWebpay
{
    public function iniciar(
        string $buyOrder,
        string $sessionId,
        int $monto,
        string $returnUrl,
    ): TransaccionWebpayIniciada {
        $response = $this->transaccion()->create(
            $buyOrder,
            $sessionId,
            $monto,
            $returnUrl,
        );

        return new TransaccionWebpayIniciada(
            token: (string) $response->getToken(),
            url: (string) $response->getUrl(),
        );
    }

    public function confirmar(string $token): ResultadoTransaccionWebpay
    {
        $response = $this->transaccion()->commit($token);
        $responseCode = (int) ($response->getResponseCode() ?? -1);

        return new ResultadoTransaccionWebpay(
            aprobado: $responseCode === 0,
            responseCode: $responseCode,
            estadoTransbank: $response->getStatus(),
            monto: (int) ($response->getAmount() ?? 0),
            buyOrder: $response->getBuyOrder(),
            sessionId: $response->getSessionId(),
            authorizationCode: $response->getAuthorizationCode(),
            paymentTypeCode: $response->getPaymentTypeCode(),
            installmentsNumber: $response->getInstallmentsNumber(),
            cardLast4: $response->getCardNumber(),
            vci: $response->getVci(),
            transaccionEn: $response->getTransactionDate(),
            payload: [
                'status' => $response->getStatus(),
                'response_code' => $responseCode,
                'amount' => $response->getAmount(),
                'buy_order' => $response->getBuyOrder(),
                'session_id' => $response->getSessionId(),
                'authorization_code' => $response->getAuthorizationCode(),
                'payment_type_code' => $response->getPaymentTypeCode(),
                'installments_number' => $response->getInstallmentsNumber(),
                'card_last4' => $response->getCardNumber(),
                'vci' => $response->getVci(),
                'transaction_date' => $response->getTransactionDate(),
            ],
        );
    }

    private function transaccion(): Transaction
    {
        $apiKey = (string) config('transbank.api_key_secret');
        $commerceCode = (string) config('transbank.commerce_code');

        if ($apiKey === '' || $commerceCode === '') {
            throw PasarelaWebpayNoConfiguradaException::becauseFaltanCredenciales();
        }

        $environment = config('transbank.environment') === 'production'
            ? Options::ENVIRONMENT_PRODUCTION
            : Options::ENVIRONMENT_INTEGRATION;

        return new Transaction(new Options($apiKey, $commerceCode, $environment));
    }
}
