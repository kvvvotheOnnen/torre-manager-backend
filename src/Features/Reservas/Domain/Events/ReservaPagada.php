<?php

namespace Features\Reservas\Domain\Events;

final readonly class ReservaPagada
{
    public function __construct(
        public string $reservaId,
        public string $proyectoId,
        public string $espacioNombre,
        public string $usuarioId,
        public string $fecha,
        public int $monto,
    ) {}
}
