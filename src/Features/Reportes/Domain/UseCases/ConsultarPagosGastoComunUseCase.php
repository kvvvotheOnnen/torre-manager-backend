<?php

namespace Features\Reportes\Domain\UseCases;

use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\Reportes\Domain\Contracts\ConsultaPagosGastoComunInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReportePagosGastoComun;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;
use RuntimeException;

/**
 * Reúne los pagos aprobados de gasto común de un período (mensual según el
 * día de corte del proyecto, o diario).
 */
final class ConsultarPagosGastoComunUseCase
{
    public function __construct(
        private readonly ConsultaPagosGastoComunInterface $consulta,
        private readonly GastosComunesRepositoryInterface $gastosComunes,
    ) {}

    /** Período mensual `AAAA-MM`. */
    public function execute(string $proyectoId, string $periodo, string $zona): ReportePagosGastoComun
    {
        return $this->consultar(
            $proyectoId,
            $this->rango($proyectoId, PeriodoPagos::MENSUAL, $periodo, $zona),
        );
    }

    /** Arma el rango: en el mensual usa el día de corte del proyecto. */
    public function rango(string $proyectoId, string $tipo, string $clave, string $zona): PeriodoPagos
    {
        return match ($tipo) {
            PeriodoPagos::MENSUAL => PeriodoPagos::mensual(
                $clave,
                $this->gastosComunes->obtenerConfiguracion($proyectoId)->diaCorte(),
                $zona,
            ),
            PeriodoPagos::DIARIO => PeriodoPagos::diario($clave, $zona),
            default => throw PeriodoReporteInvalidoException::porTipo($tipo),
        };
    }

    public function consultar(
        string $proyectoId,
        PeriodoPagos $rango,
        bool $parcial = false,
        ?string $datosHasta = null,
    ): ReportePagosGastoComun {
        $nombre = $this->consulta->nombreProyecto($proyectoId)
            ?? throw new RuntimeException('El proyecto no existe.');

        return new ReportePagosGastoComun(
            proyectoNombre: $nombre,
            periodo: $rango,
            filas: $this->consulta->pagosAprobados($proyectoId, $rango),
            metricas: $this->consulta->metricas($proyectoId, $rango),
            parcial: $parcial,
            datosHasta: $datosHasta,
        );
    }
}
