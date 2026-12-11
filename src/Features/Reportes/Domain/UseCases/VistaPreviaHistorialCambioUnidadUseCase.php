<?php

namespace Features\Reportes\Domain\UseCases;

use DateTimeImmutable;
use DateTimeZone;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialCambioUnidadInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;

/**
 * PDF parcial con los movimientos de hoy hasta el momento. Se genera en
 * memoria y no se guarda en el almacenamiento de reportes.
 */
final class VistaPreviaHistorialCambioUnidadUseCase
{
    public function __construct(
        private readonly ConsultarHistorialCambioUnidadUseCase $consultar,
        private readonly GeneradorPdfHistorialCambioUnidadInterface $generador,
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
