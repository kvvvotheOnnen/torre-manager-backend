<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfPagosGastoComunInterface;
use Features\Reportes\Domain\Entities\ReportePagosGuardado;

/**
 * Genera y guarda el PDF de pagos de gasto común de un período. Es
 * idempotente: si el archivo ya existe solo se regenera con `$forzar`.
 */
final class GuardarReportePagosGastoComunUseCase
{
    public function __construct(
        private readonly ConsultarPagosGastoComunUseCase $consultar,
        private readonly GeneradorPdfPagosGastoComunInterface $generador,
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
        $rango = $this->consultar->rango($proyectoId, $tipo, $clave, $zona);
        $ruta = ReportePagosGuardado::ruta($prefijo, $proyectoId, $rango->tipo(), $rango->clave());

        if (! $forzar && $this->almacen->existe($ruta)) {
            return false;
        }

        $pdf = $this->generador->generar($this->consultar->consultar($proyectoId, $rango));
        $this->almacen->guardar($ruta, $pdf);

        return true;
    }
}
