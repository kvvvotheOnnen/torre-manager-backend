<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\HistorialSolicitudesResidenteGuardado;

/** Devuelve los bytes de un PDF de historial de solicitudes de residente guardado, o null si no existe. */
final class DescargarHistorialSolicitudesResidenteUseCase
{
    public function __construct(
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    public function execute(string $proyectoId, string $tipo, string $clave, string $prefijo): ?string
    {
        return $this->almacen->contenido(
            HistorialSolicitudesResidenteGuardado::ruta($prefijo, $proyectoId, $tipo, $clave),
        );
    }
}
