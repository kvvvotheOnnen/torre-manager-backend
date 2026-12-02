<?php

namespace Features\GastosComunes\Domain\Exceptions;

use RuntimeException;

final class ConfiguracionGastoComunInvalidaException extends RuntimeException
{
    public static function becauseAlicuotasNoSumanCien(): self
    {
        return new self('La suma de alícuotas de las unidades debe ser 100% para generar las boletas.');
    }

    public static function becausePeriodoSinTotales(): self
    {
        return new self('Debes guardar los totales del período antes de generar las boletas.');
    }

    public static function becausePeriodoYaGenerado(): self
    {
        return new self('El período ya tiene boletas generadas.');
    }

    public static function becauseSinUnidades(): self
    {
        return new self('El proyecto no tiene unidades principales para generar boletas.');
    }

    public static function becauseSinConfiguracion(): self
    {
        return new self('Debes configurar el gasto común antes de generar las boletas.');
    }
}
