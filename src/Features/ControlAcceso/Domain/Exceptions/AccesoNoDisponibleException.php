<?php

namespace Features\ControlAcceso\Domain\Exceptions;

use RuntimeException;

final class AccesoNoDisponibleException extends RuntimeException
{
    public static function porqueYaSalio(): self
    {
        return new self('Este acceso ya registró su salida.');
    }

    public static function porqueNoEstaDentro(): self
    {
        return new self('No hay una entrada abierta para registrar la salida.');
    }

    public static function porqueYaEstaDentro(): self
    {
        return new self('La visita ya tiene una entrada abierta.');
    }
}
