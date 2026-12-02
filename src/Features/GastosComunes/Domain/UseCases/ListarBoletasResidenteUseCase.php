<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\BoletaGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class ListarBoletasResidenteUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    /** @return BoletaGastoComun[] */
    public function execute(string $usuarioId, string $proyectoId): array
    {
        return $this->repository->listarBoletasDeUsuario($usuarioId, $proyectoId);
    }
}
