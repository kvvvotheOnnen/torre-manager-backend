<?php

namespace Features\GastosComunes\Domain\Exceptions;

use RuntimeException;

final class MultaGastoComunInvalidaException extends RuntimeException
{
    public static function becauseUnidadNoPerteneceAlProyecto(): self
    {
        return new self('La unidad seleccionada no pertenece al proyecto activo.');
    }

    public static function becauseNoEncontrada(): self
    {
        return new self('La multa no existe o no pertenece al proyecto activo.');
    }

    public static function becauseYaPagada(): self
    {
        return new self('No se puede eliminar una multa que ya fue pagada.');
    }

    public static function becauseConPagoEnCurso(): self
    {
        return new self('No se puede eliminar la multa porque tiene un pago en curso.');
    }

    public static function becauseMontoInvalido(): self
    {
        return new self('El monto de la multa debe ser mayor a cero.');
    }

    public static function becauseMontoFueraDeRango(): self
    {
        return new self('El monto de la multa debe estar entre $100 y $10.000.000.');
    }
}
