<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AgregadorReporteDiarioInterface;
use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfReporteInterface;
use Features\Reportes\Domain\Entities\EstadoReporteDiario;
use Features\Reportes\Domain\Entities\ReporteDiario;
use Features\Reportes\Domain\Repositories\ReporteDiarioRepositoryInterface;
use Throwable;

final class GenerarReporteDiarioUseCase
{
    public function __construct(
        private readonly ReporteDiarioRepositoryInterface $reportes,
        private readonly AgregadorReporteDiarioInterface $agregador,
        private readonly GeneradorPdfReporteInterface $pdf,
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    public function execute(
        string $proyectoId,
        string $fecha,
        bool $forzar = false,
        string $origen = 'manual',
    ): ReporteDiario {
        $existente = $this->reportes->buscar($proyectoId, $fecha);

        if ($existente !== null
            && $existente->estado() === EstadoReporteDiario::Generado
            && ! $forzar) {
            return $existente;
        }

        try {
            $contenido = $this->agregador->generar($proyectoId, $fecha);
            $bytes = $this->pdf->generar($contenido);
            $ruta = $this->construirRuta($proyectoId, $fecha);

            $this->almacen->guardar($ruta, $bytes);

            return $this->reportes->guardar(
                proyectoId: $proyectoId,
                fecha: $fecha,
                estado: EstadoReporteDiario::Generado,
                ruta: $ruta,
                tamano: strlen($bytes),
                datos: $contenido->aArray(),
                origen: $origen,
            );
        } catch (Throwable $exception) {
            // Una regeneración fallida no debe destruir un reporte válido que
            // ya está publicado: se conserva su metadata y su PDF intactos.
            $reporteValido = $existente !== null
                && $existente->estado() === EstadoReporteDiario::Generado
                && $existente->ruta() !== null;

            if (! $reporteValido) {
                $this->reportes->guardar(
                    proyectoId: $proyectoId,
                    fecha: $fecha,
                    estado: EstadoReporteDiario::Fallido,
                    error: mb_substr($exception->getMessage(), 0, 1000),
                    origen: $origen,
                );
            }

            throw $exception;
        }
    }

    private function construirRuta(string $proyectoId, string $fecha): string
    {
        $prefijo = trim((string) config('reportes.prefijo', 'reportes'), '/');

        return "{$prefijo}/{$proyectoId}/{$fecha}.pdf";
    }
}
