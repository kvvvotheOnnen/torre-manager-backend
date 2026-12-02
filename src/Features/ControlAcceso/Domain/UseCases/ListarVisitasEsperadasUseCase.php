<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\ControlAcceso\Domain\Entities\Visita;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;
use Features\ControlAcceso\Domain\Services\VigenciaVisitaService;

final class ListarVisitasEsperadasUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
        private readonly VigenciaVisitaService $vigencias,
    ) {}

    /** @return Visita[] */
    public function execute(string $proyectoId): array
    {
        $configuracion = $this->repositorio->obtenerConfiguracion($proyectoId);

        return $this->repositorio->listarVisitasPorFecha(
            $proyectoId,
            $this->vigencias->hoy($configuracion),
        );
    }
}
