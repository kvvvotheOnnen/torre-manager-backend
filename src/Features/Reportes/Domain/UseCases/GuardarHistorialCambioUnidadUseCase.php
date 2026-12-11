<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialCambioUnidadInterface;
use Features\Reportes\Domain\Entities\HistorialCambioUnidadGuardado;

/**
 * Genera y guarda el PDF de historial de cambios de unidad de un día o un mes. Es
 * idempotente: si el archivo ya existe solo se regenera con `$forzar`.
 */
final class GuardarHistorialCambioUnidadUseCase
{
    public function __construct(
        private readonly ConsultarHistorialCambioUnidadUseCase $consultar,
        private readonly GeneradorPdfHistorialCambioUnidadInterface $generador,
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    /** @return bool true si se generó; false si ya existía. */
    public function execute(
        string $proyectoId,
        string $tipo,
        string $clave,
        string $zona,
        string $prefijo,
        bool $forzar = false,
    ): bool {
        $periodo = $this->consultar->rango($tipo, $clave, $zona);
        $ruta = HistorialCambioUnidadGuardado::ruta($prefijo, $proyectoId, $periodo->tipo(), $periodo->clave());

        if (! $forzar && $this->almacen->existe($ruta)) {
            return false;
        }

        $pdf = $this->generador->generar($this->consultar->consultar($proyectoId, $periodo));
        $this->almacen->guardar($ruta, $pdf);

        return true;
    }
}
