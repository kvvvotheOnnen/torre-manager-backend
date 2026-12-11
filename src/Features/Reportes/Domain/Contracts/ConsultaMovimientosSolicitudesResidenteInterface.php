<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\MovimientoSolicitudResidente;
use Features\Reportes\Domain\Entities\PeriodoPagos;

interface ConsultaMovimientosSolicitudesResidenteInterface
{
    public function nombreProyecto(string $proyectoId): ?string;

    /**
     * Recepciones, aprobaciones y rechazos de solicitudes del período, ordenados por hora.
     *
     * @return MovimientoSolicitudResidente[]
     */
    public function movimientos(string $proyectoId, PeriodoPagos $periodo): array;

    /** Solicitudes recibidas antes del fin del período y aún sin decidir a esa hora. */
    public function pendientesAlCierre(string $proyectoId, PeriodoPagos $periodo): int;
}
