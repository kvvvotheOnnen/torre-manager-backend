<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\ConsultaMovimientosSolicitudesResidenteInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReporteHistorialSolicitudesResidente;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;

/** Arma el historial de solicitudes de residente de un día o un mes calendario. */
final class ConsultarHistorialSolicitudesResidenteUseCase
{
    public function __construct(
        private readonly ConsultaMovimientosSolicitudesResidenteInterface $consulta,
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
    ): ReporteHistorialSolicitudesResidente {
        return new ReporteHistorialSolicitudesResidente(
            proyectoNombre: $this->consulta->nombreProyecto($proyectoId) ?? 'Proyecto',
            periodo: $periodo,
            movimientos: $this->consulta->movimientos($proyectoId, $periodo),
            pendientesAlCierre: $this->consulta->pendientesAlCierre($proyectoId, $periodo),
            parcial: $parcial,
            datosHasta: $datosHasta,
        );
    }
}
