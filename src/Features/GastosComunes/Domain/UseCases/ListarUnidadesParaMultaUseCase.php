<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\UnidadMulta;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ListarUnidadesParaMultaUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    /** @return UnidadMulta[] */
    public function execute(string $proyectoId, ?string $busqueda = null): array
    {
        return $this->repository->listarUnidadesParaMulta($proyectoId, $busqueda);
    }
}
