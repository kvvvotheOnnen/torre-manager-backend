<?php

namespace Features\Comunicados\Domain\UseCases;

use Features\Comunicados\Domain\Entities\Comunicado;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;

final class ListarHistorialComunicadosUseCase
{
    public function __construct(
        private readonly ComunicadosRepositoryInterface $repository,
    ) {}

    /**
     * @return Comunicado[]
     */
    public function execute(string $proyectoId, string $usuarioId): array
    {
        return $this->repository->listar(
            proyectoId: $proyectoId,
            usuarioId: $usuarioId,
            esGestor: true,
            incluirMetricas: true,
        );
    }
}
