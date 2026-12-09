<?php

namespace Features\Reservas\Domain\Events;

final readonly class ReservaAprobada
{
    public function __construct(
        public string $reservaId,
        public string $proyectoId,
        public string $espacioNombre,
        public string $usuarioId,
        public string $solicitanteNombre,
        public string $unidadIdentificador,
        public string $fecha,
        public string $motivo,
        public ?int $monto = null,
        public ?string $pagoExpiraEn = null,
    ) {}
}
