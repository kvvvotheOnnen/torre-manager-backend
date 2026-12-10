<?php

namespace Features\Reportes\Domain\UseCases;

use DateTimeImmutable;
use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfPagosGastoComunInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReportePagosGuardado;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;
use Features\Reportes\Domain\Exceptions\ReportePagosNoEncontradoException;

/**
 * PDF mensual de pagos de gasto común, con el mismo criterio del reporte
 * diario de operaciones:
 * - período cerrado: solo se recupera el PDF guardado (nunca se regenera);
 * - período en curso: vista previa parcial generada al momento, sin guardar;
 * - período futuro: no existe.
 */
final class ObtenerReportePagosGastoComunUseCase
{
    public function __construct(
        private readonly ConsultarPagosGastoComunUseCase $consultar,
        private readonly GeneradorPdfPagosGastoComunInterface $generador,
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    /** @return array{pdf: string, parcial: bool} */
    public function execute(
        string $proyectoId,
        string $periodo,
        string $zona,
        string $prefijo,
        DateTimeImmutable $ahora,
    ): array {
        $rango = $this->consultar->rango($proyectoId, PeriodoPagos::MENSUAL, $periodo, $zona);

        if ($ahora < $rango->inicio()) {
            throw PeriodoReporteInvalidoException::porFuturo($periodo);
        }

        if ($ahora >= $rango->fin()) {
            $pdf = $this->almacen->contenido(
                ReportePagosGuardado::ruta($prefijo, $proyectoId, PeriodoPagos::MENSUAL, $rango->clave()),
            );

            return $pdf !== null
                ? ['pdf' => $pdf, 'parcial' => false]
                : throw ReportePagosNoEncontradoException::paraPeriodo($rango->clave());
        }

        $reporte = $this->consultar->consultar(
            $proyectoId,
            $rango,
            parcial: true,
            datosHasta: $ahora->setTimezone($rango->inicio()->getTimezone())->format('d/m/Y H:i'),
        );

        return ['pdf' => $this->generador->generar($reporte), 'parcial' => true];
    }
}
