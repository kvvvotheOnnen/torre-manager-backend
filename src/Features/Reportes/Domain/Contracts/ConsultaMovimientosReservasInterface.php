<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\MovimientoReserva;
use Features\Reportes\Domain\Entities\PeriodoPagos;

interface ConsultaMovimientosReservasInterface
{
    public function nombreProyecto(string $proyectoId): ?string;

    /**
     * Solicitudes, decisiones, pagos aprobados, bloqueos y desbloqueos del
     * período, ordenados por hora.
     *
     * @return MovimientoReserva[]
     */
    public function movimientos(string $proyectoId, PeriodoPagos $periodo): array;
}
