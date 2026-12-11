<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\HistorialQuinchoGuardado;

/** Devuelve los bytes de un PDF de historial del quincho guardado, o null si no existe. */
final class DescargarHistorialQuinchoUseCase
{
    public function __construct(
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    public function execute(string $proyectoId, string $tipo, string $clave, string $prefijo): ?string
    {
        return $this->almacen->contenido(
            HistorialQuinchoGuardado::ruta($prefijo, $proyectoId, $tipo, $clave),
        );
    }
}
