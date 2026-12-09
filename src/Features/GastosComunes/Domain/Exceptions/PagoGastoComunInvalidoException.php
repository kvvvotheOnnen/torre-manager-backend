<?php

namespace Features\GastosComunes\Domain\Exceptions;

use RuntimeException;

final class PagoGastoComunInvalidoException extends RuntimeException
{
    public static function becauseBoletaNoEncontrada(): self
    {
        return new self('La boleta no existe o no pertenece a tus unidades.');
    }

    public static function becauseBoletaYaPagada(): self
    {
        return new self('Esta boleta ya fue pagada.');
    }

    public static function becausePagoNoEncontrado(): self
    {
        return new self('No encontramos la transacción de pago.');
    }

    public static function becauseMultaObligatoria(): self
    {
        return new self('La multa es obligatoria desde la cuarta boleta: debes pagar el gasto común junto con la multa.');
    }
}
