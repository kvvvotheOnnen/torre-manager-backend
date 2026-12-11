<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\MovimientoPaquete;
use Features\Reportes\Domain\Entities\PeriodoPagos;

interface ConsultaMovimientosPaqueteriaInterface
{
    public function nombreProyecto(string $proyectoId): ?string;

    /**
     * Ingresos y retiros de paquetes dentro del período, ordenados por hora.
     *
     * @return MovimientoPaquete[]
     */
    public function movimientos(string $proyectoId, PeriodoPagos $periodo): array;

    /** Paquetes recibidos antes del fin del período y no retirados a esa hora. */
    public function pendientesAlCierre(string $proyectoId, PeriodoPagos $periodo): int;
}
