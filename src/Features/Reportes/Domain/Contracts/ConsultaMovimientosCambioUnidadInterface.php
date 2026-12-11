<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\MovimientoCambioUnidad;
use Features\Reportes\Domain\Entities\PeriodoPagos;

interface ConsultaMovimientosCambioUnidadInterface
{
    public function nombreProyecto(string $proyectoId): ?string;

    /**
     * Cambios de unidad, liberaciones y anexos del período, ordenados por hora.
     *
     * @return MovimientoCambioUnidad[]
     */
    public function movimientos(string $proyectoId, PeriodoPagos $periodo): array;
}
