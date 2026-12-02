<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\ControlAcceso\Domain\Entities\Estacionamiento;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;

final class ListarEstacionamientosUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
    ) {}

    /** @return Estacionamiento[] */
    public function execute(string $proyectoId): array
    {
        return $this->repositorio->listarEstacionamientos($proyectoId);
    }
}
