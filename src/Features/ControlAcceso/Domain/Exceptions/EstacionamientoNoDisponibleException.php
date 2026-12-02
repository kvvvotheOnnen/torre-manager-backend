<?php

namespace Features\ControlAcceso\Domain\Exceptions;

use RuntimeException;

final class EstacionamientoNoDisponibleException extends RuntimeException
{
    public static function porqueNoHayEspacios(): self
    {
        return new self('No hay estacionamientos de visita disponibles.');
    }

    public static function porqueEstaOcupado(): self
    {
        return new self('El estacionamiento seleccionado está ocupado.');
    }

    public static function porqueNoCorresponde(): self
    {
        return new self('El estacionamiento seleccionado no corresponde a este acceso.');
    }

    public static function porqueFueraDeHorario(string $hora): self
    {
        return new self("El estacionamiento de visitas solo está disponible hasta las {$hora}.");
    }
}
