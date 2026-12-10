<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\ReportePagosGuardado;

/** Devuelve los bytes de un PDF de pagos guardado, o null si no existe. */
final class DescargarReportePagosGastoComunUseCase
{
    public function __construct(
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    public function execute(string $proyectoId, string $tipo, string $clave, string $prefijo): ?string
    {
        return $this->almacen->contenido(
            ReportePagosGuardado::ruta($prefijo, $proyectoId, $tipo, $clave),
        );
    }
}
