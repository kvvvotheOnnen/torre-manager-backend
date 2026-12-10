<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\EstadoReporteDiario;
use Features\Reportes\Domain\Entities\ReporteDiario;
use Features\Reportes\Domain\Exceptions\ReporteDiarioNoEncontradoException;
use Features\Reportes\Domain\Repositories\ReporteDiarioRepositoryInterface;

final class RecuperarReporteDiarioHistoricoUseCase
{
    public function __construct(
        private readonly ReporteDiarioRepositoryInterface $reportes,
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    public function execute(string $proyectoId, string $fecha): ReporteDiario
    {
        $ruta = $this->construirRuta($proyectoId, $fecha);
        $existente = $this->reportes->buscar($proyectoId, $fecha);

        $rutas = array_values(array_unique(array_filter([
            $existente?->ruta(),
            $ruta,
        ])));

        foreach ($rutas as $rutaDisponible) {
            if ($this->almacen->existe($rutaDisponible)) {
                if ($existente !== null && $existente->ruta() === $rutaDisponible) {
                    return $existente;
                }

                return $this->reportes->guardar(
                    proyectoId: $proyectoId,
                    fecha: $fecha,
                    estado: EstadoReporteDiario::Generado,
                    ruta: $rutaDisponible,
                    tamano: $this->almacen->tamano($rutaDisponible),
                    origen: 'recuperado_s3',
                );
            }
        }

        throw ReporteDiarioNoEncontradoException::porqueNoExiste($fecha);
    }

    private function construirRuta(string $proyectoId, string $fecha): string
    {
        $prefijo = trim((string) config('reportes.prefijo', 'reportes'), '/');

        return "{$prefijo}/{$proyectoId}/{$fecha}.pdf";
    }
}
