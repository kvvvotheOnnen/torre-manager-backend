<?php

namespace Features\GastosComunes\Domain\Exceptions;

use RuntimeException;

final class PasarelaWebpayNoConfiguradaException extends RuntimeException
{
    public static function becauseFaltanCredenciales(): self
    {
        return new self('La pasarela de pagos no está configurada.');
    }
}
