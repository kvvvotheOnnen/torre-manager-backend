<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\ControlAcceso\Domain\Entities\Visita;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;

final class ListarMisVisitasUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
    ) {}

    /** @return Visita[] */
    public function execute(string $usuarioId, string $proyectoId): array
    {
        return $this->repositorio->listarVisitasDeUsuario($usuarioId, $proyectoId);
    }
}
