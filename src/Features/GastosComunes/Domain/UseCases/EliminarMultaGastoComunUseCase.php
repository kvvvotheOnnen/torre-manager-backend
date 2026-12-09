<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Exceptions\MultaGastoComunInvalidaException;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class EliminarMultaGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    /**
     * @throws MultaGastoComunInvalidaException
     */
    public function execute(string $proyectoId, string $usuarioId, string $multaId): void
    {
        $this->repository->eliminarMulta($proyectoId, $usuarioId, $multaId);
    }
}
