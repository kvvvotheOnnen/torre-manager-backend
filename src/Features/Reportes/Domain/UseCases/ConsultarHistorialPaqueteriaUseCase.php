<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\ConsultaMovimientosPaqueteriaInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReporteHistorialPaqueteria;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;

/** Arma el contenido del historial de paquetería de un día o un mes calendario. */
final class ConsultarHistorialPaqueteriaUseCase
{
    public function __construct(
        private readonly ConsultaMovimientosPaqueteriaInterface $consulta,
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
    ): ReporteHistorialPaqueteria {
        return new ReporteHistorialPaqueteria(
            proyectoNombre: $this->consulta->nombreProyecto($proyectoId) ?? 'Proyecto',
            periodo: $periodo,
            movimientos: $this->consulta->movimientos($proyectoId, $periodo),
            pendientesAlCierre: $this->consulta->pendientesAlCierre($proyectoId, $periodo),
            parcial: $parcial,
            datosHasta: $datosHasta,
        );
    }
}
