<?php

namespace Features\Comunicados\Domain\UseCases;

use Features\Comunicados\Domain\Entities\Comunicado;
use Features\Comunicados\Domain\Entities\EstadoComunicado;
use Features\Comunicados\Domain\Entities\TipoComunicado;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;

final class ListarAlertasActivasUseCase
{
    public function __construct(
        private readonly ComunicadosRepositoryInterface $repository,
    ) {}

    /**
     * @return Comunicado[]
     */
    public function execute(string $proyectoId, string $usuarioId, bool $esGestor): array
    {
        return $this->repository->listar(
            proyectoId: $proyectoId,
            usuarioId: $usuarioId,
            esGestor: $esGestor,
            tipo: TipoComunicado::Alerta,
            estado: EstadoComunicado::Activa,
        );
    }
}
