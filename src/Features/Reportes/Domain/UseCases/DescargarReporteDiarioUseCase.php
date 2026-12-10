<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\ReporteDiario;
use Features\Reportes\Domain\Exceptions\ReporteDiarioNoEncontradoException;
use Features\Reportes\Domain\Repositories\ReporteDiarioRepositoryInterface;

final class DescargarReporteDiarioUseCase
{
    public function __construct(
        private readonly ReporteDiarioRepositoryInterface $reportes,
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    public function execute(string $proyectoId, string $fecha): ReporteDiario
    {
        $reporte = $this->reportes->buscar($proyectoId, $fecha);

        if ($reporte === null) {
            throw ReporteDiarioNoEncontradoException::porqueNoExiste($fecha);
        }

        if ($reporte->ruta() === null || ! $this->almacen->existe($reporte->ruta())) {
            throw ReporteDiarioNoEncontradoException::porqueNoTieneArchivo($fecha);
        }

        return $reporte;
    }

    public function contenido(ReporteDiario $reporte): string
    {
        $ruta = $reporte->ruta();

        if ($ruta === null) {
            throw ReporteDiarioNoEncontradoException::porqueNoTieneArchivo($reporte->fecha());
        }

        $contenido = $this->almacen->contenido($ruta);

        if ($contenido === null) {
            throw ReporteDiarioNoEncontradoException::porqueNoTieneArchivo($reporte->fecha());
        }

        return $contenido;
    }
}
