<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\HistorialCambioUnidadGuardado;

/** Devuelve los bytes de un PDF de historial de cambios de unidad guardado, o null si no existe. */
final class DescargarHistorialCambioUnidadUseCase
{
    public function __construct(
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    public function execute(string $proyectoId, string $tipo, string $clave, string $prefijo): ?string
    {
        return $this->almacen->contenido(
            HistorialCambioUnidadGuardado::ruta($prefijo, $proyectoId, $tipo, $clave),
        );
    }
}
