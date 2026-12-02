<?php

namespace Features\Reservas\Domain\Entities;

final class TerminosReserva
{
    public const VERSION = '2026-12-01';

    public static function texto(): string
    {
        return 'Al reservar un espacio común te comprometes a usarlo de forma responsable, '
            .'respetar el horario reservado y las normas de convivencia del condominio. '
            .'El administrador podrá rechazar o cancelar la reserva por incumplimiento.';
    }
}
