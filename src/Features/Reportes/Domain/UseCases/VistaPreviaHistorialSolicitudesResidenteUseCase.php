<?php

namespace Features\Reportes\Domain\UseCases;

use DateTimeImmutable;
use DateTimeZone;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialSolicitudesResidenteInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;

/**
 * PDF parcial con los movimientos de hoy hasta el momento. Se genera en
 * memoria y no se guarda en el almacenamiento de reportes.
 */
final class VistaPreviaHistorialSolicitudesResidenteUseCase
{
    public function __construct(
        private readonly ConsultarHistorialSolicitudesResidenteUseCase $consultar,
        private readonly GeneradorPdfHistorialSolicitudesResidenteInterface $generador,
    ) {}

    /** @return array{pdf: string, fecha: string} */
    public function execute(string $proyectoId, string $zona, DateTimeImmutable $ahora): array
    {
        $local = $ahora->setTimezone(new DateTimeZone($zona));
        $periodo = PeriodoPagos::diario($local->format('Y-m-d'), $zona);

        $reporte = $this->consultar->consultar(
            $proyectoId,
            $periodo,
            parcial: true,
            datosHasta: $local->format('d/m/Y H:i'),
        );

        return ['pdf' => $this->generador->generar($reporte), 'fecha' => $periodo->clave()];
    }
}
