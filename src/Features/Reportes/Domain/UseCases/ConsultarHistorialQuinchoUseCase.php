<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\ConsultaMovimientosReservasInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReporteHistorialQuincho;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;

/** Arma el historial de reservas del quincho de un día o un mes calendario. */
final class ConsultarHistorialQuinchoUseCase
{
    public function __construct(
        private readonly ConsultaMovimientosReservasInterface $consulta,
    ) {}

    /** @throws PeriodoReporteInvalidoException */
    public function rango(string $tipo, string $clave, string $zona): PeriodoPagos
    {
        return match ($tipo) {
            PeriodoPagos::DIARIO => PeriodoPagos::diario($clave, $zona),
            PeriodoPagos::MENSUAL => PeriodoPagos::mesCalendario($clave, $zona),
            default => throw PeriodoReporteInvalidoException::porTipo($tipo),
        };
    }

    public function consultar(
        string $proyectoId,
        PeriodoPagos $periodo,
        bool $parcial = false,
        ?string $datosHasta = null,
    ): ReporteHistorialQuincho {
        return new ReporteHistorialQuincho(
            proyectoNombre: $this->consulta->nombreProyecto($proyectoId) ?? 'Proyecto',
            periodo: $periodo,
            movimientos: $this->consulta->movimientos($proyectoId, $periodo),
            parcial: $parcial,
            datosHasta: $datosHasta,
        );
    }
}
