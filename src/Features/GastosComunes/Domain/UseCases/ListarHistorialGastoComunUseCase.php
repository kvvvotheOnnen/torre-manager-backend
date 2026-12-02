<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\CambioGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ListarHistorialGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    /** @return CambioGastoComun[] */
    public function execute(string $proyectoId, int $limite = 100): array
    {
        return $this->repository->listarHistorial($proyectoId, $limite);
    }
}
