<?php

namespace Features\Reportes\Domain\UseCases;

use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\Reportes\Domain\Contracts\ConsultaPagosGastoComunInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReportePagosGastoComun;
use RuntimeException;

/**
 * Reúne los pagos aprobados de gasto común de un período mensual, usando el
 * día de corte configurado para el proyecto.
 */
final class ConsultarPagosGastoComunUseCase
{
    public function __construct(
        private readonly ConsultaPagosGastoComunInterface $consulta,
        private readonly GastosComunesRepositoryInterface $gastosComunes,
    ) {}

    public function execute(string $proyectoId, string $periodo, string $zona): ReportePagosGastoComun
    {
        $nombre = $this->consulta->nombreProyecto($proyectoId)
            ?? throw new RuntimeException('El proyecto no existe.');

        $diaCorte = $this->gastosComunes->obtenerConfiguracion($proyectoId)->diaCorte();
        $rango = PeriodoPagos::desde($periodo, $diaCorte, $zona);

        return new ReportePagosGastoComun(
            proyectoNombre: $nombre,
            periodo: $rango,
            filas: $this->consulta->pagosAprobados($proyectoId, $rango),
        );
    }
}
