<?php

namespace Features\Comunicados\Domain\UseCases;

use Features\Comunicados\Domain\Exceptions\AccionComunicadoNoPermitidaException;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;

final class EliminarComunicadoUseCase
{
    public function __construct(
        private readonly ComunicadosRepositoryInterface $repository,
    ) {}

    public function execute(string $id, string $proyectoId): void
    {
        $comunicado = $this->repository->obtener($id, $proyectoId, '0', true);

        if ($comunicado->esAlerta()) {
            throw AccionComunicadoNoPermitidaException::porqueElTipoNoLoPermite();
        }

        $this->repository->eliminar($id, $proyectoId);
    }
}
