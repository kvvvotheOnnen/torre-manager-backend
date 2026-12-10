<?php

namespace Features\Paqueteria\Domain\UseCases;

use Features\Paqueteria\Domain\Entities\Paquete;
use Features\Paqueteria\Domain\Repositories\PaqueteriaRepositoryInterface;

final class ListarPaquetesUseCase
{
    public function __construct(
        private readonly PaqueteriaRepositoryInterface $repository,
    ) {}

    /**
     * @return Paquete[]
     */
    public function execute(string $usuarioId, string $proyectoId, bool $gestionaProyecto): array
    {
        return $gestionaProyecto
            ? $this->repository->listarDelProyecto($proyectoId)
            : $this->repository->listarDelResidente($usuarioId, $proyectoId);
    }
}
