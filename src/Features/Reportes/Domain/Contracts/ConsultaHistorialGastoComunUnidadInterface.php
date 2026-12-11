<?php

namespace Features\Reportes\Domain\Contracts;

use Features\Reportes\Domain\Entities\ReporteHistorialGastoComunUnidad;

interface ConsultaHistorialGastoComunUnidadInterface
{
    /**
     * Historial de la unidad entre dos meses `YYYY-MM` (ambos incluidos).
     * Devuelve null si la unidad no pertenece al proyecto.
     */
    public function obtener(
        string $proyectoId,
        string $unidadId,
        string $desde,
        string $hasta,
    ): ?ReporteHistorialGastoComunUnidad;
}
