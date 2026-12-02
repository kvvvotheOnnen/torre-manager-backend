<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\PagoGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ListarPagosGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    /** @return PagoGastoComun[] */
    public function execute(
        string $proyectoId,
        ?string $periodo = null,
        ?string $estado = null,
    ): array {
        return $this->repository->listarPagosAdmin($proyectoId, $periodo, $estado);
    }
}
