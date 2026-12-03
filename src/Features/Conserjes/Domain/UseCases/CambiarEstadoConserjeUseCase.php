<?php

namespace Features\Conserjes\Domain\UseCases;

use Features\Conserjes\Domain\Entities\Conserje;
use Features\Conserjes\Domain\Repositories\ConserjeRepositoryInterface;
use InvalidArgumentException;

final class CambiarEstadoConserjeUseCase
{
    public function __construct(
        private readonly ConserjeRepositoryInterface $repository,
    ) {}

    /**
     * @throws InvalidArgumentException
     */
    public function execute(string $proyectoId, string $usuarioId, string $estado): Conserje
    {
        if (! in_array($estado, ['activo', 'inactivo'], true)) {
            throw new InvalidArgumentException('El estado del conserje no es válido.');
        }

        return $this->repository->cambiarEstadoMembresia($proyectoId, $usuarioId, $estado);
    }
}
