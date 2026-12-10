<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AgregadorReporteDiarioInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfReporteInterface;

/**
 * Genera un PDF efímero con los movimientos del día en curso.
 *
 * No persiste metadata ni guarda el archivo en el almacenamiento: su único
 * objetivo es mostrar al administrador un corte parcial sin interferir con el
 * reporte diario que genera el scheduler al cierre del día.
 */
final class GenerarVistaPreviaReporteUseCase
{
    public function __construct(
        private readonly AgregadorReporteDiarioInterface $agregador,
        private readonly GeneradorPdfReporteInterface $pdf,
    ) {}

    public function execute(string $proyectoId, string $fecha): string
    {
        $contenido = $this->agregador->generar($proyectoId, $fecha);

        return $this->pdf->generar($contenido, true);
    }
}
