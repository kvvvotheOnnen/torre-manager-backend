<?php

namespace Features\Acceso\Domain\Repositories;

use Features\Acceso\Domain\Entities\CambioUnidadHistorial;

interface HistorialCambioUnidadRepositoryInterface
{
    /**
     * @return CambioUnidadHistorial[]
     */
    public function listar(
        string $proyectoId,
        ?string $tipo = null,
        int $limite = 100,
    ): array;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function registrar(
        string $proyectoId,
        ?string $usuarioId,
        string $tipo,
        string $resumen,
        array $datos,
    ): void;
}
