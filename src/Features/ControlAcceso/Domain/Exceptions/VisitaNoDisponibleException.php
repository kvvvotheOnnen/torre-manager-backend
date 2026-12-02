<?php

namespace Features\ControlAcceso\Domain\Exceptions;

use RuntimeException;

final class VisitaNoDisponibleException extends RuntimeException
{
    public static function porqueNoEstaActiva(): self
    {
        return new self('La visita no está activa.');
    }

    public static function porqueLaFechaPaso(): self
    {
        return new self('La visita corresponde a otra fecha.');
    }

    public static function porqueYaComenzo(): self
    {
        return new self('La visita ya registró su entrada.');
    }
}
