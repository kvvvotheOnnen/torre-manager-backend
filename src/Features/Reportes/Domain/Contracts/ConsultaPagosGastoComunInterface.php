<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\FilaPagoGastoComun;
use Features\Reportes\Domain\Entities\MetricasPagosGastoComun;
use Features\Reportes\Domain\Entities\PeriodoPagos;

interface ConsultaPagosGastoComunInterface
{
    public function nombreProyecto(string $proyectoId): ?string;

    /**
     * Pagos aprobados del proyecto con fecha de pago dentro del período,
     * ordenados del más antiguo al más reciente. Sin límite de filas.
     *
     * @return FilaPagoGastoComun[]
     */
    public function pagosAprobados(string $proyectoId, PeriodoPagos $periodo): array;

    /**
     * Unidades que pagaron frente a las que no, y unidades multadas que
     * pagaron su multa en el período frente a las que no.
     */
    public function metricas(string $proyectoId, PeriodoPagos $periodo): MetricasPagosGastoComun;
}
