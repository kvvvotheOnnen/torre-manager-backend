<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\MultaGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ListarHistorialMultasGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    /** @return MultaGastoComun[] */
    public function execute(string $proyectoId): array
    {
        return $this->repository->listarHistorialMultas($proyectoId);
    }
}
