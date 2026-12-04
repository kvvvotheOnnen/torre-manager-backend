<?php

namespace Features\Acceso\Domain\UseCases;

use Features\Acceso\Domain\Entities\CambioUnidadHistorial;
use Features\Acceso\Domain\Repositories\HistorialCambioUnidadRepositoryInterface;

final class ListarHistorialCambioUnidadUseCase
{
    public function __construct(
        private readonly HistorialCambioUnidadRepositoryInterface $historial,
    ) {}

    /** @return CambioUnidadHistorial[] */
    public function execute(string $proyectoId, ?string $tipo = null): array
    {
        return $this->historial->listar($proyectoId, $tipo);
    }
}
