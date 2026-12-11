<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\HistorialPaqueteriaGuardado;

/** Devuelve los bytes de un PDF de historial de paquetería guardado, o null si no existe. */
final class DescargarHistorialPaqueteriaUseCase
{
    public function __construct(
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    public function execute(string $proyectoId, string $tipo, string $clave, string $prefijo): ?string
    {
        return $this->almacen->contenido(
            HistorialPaqueteriaGuardado::ruta($prefijo, $proyectoId, $tipo, $clave),
        );
    }
}
