<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\MultaGastoComun;
use Features\GastosComunes\Domain\Exceptions\MultaGastoComunInvalidaException;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class CrearMultaGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    /**
     * @throws MultaGastoComunInvalidaException
     */
    public function execute(
        string $proyectoId,
        string $usuarioId,
        string $unidadPrincipalId,
        int $monto,
        string $motivo,
    ): MultaGastoComun {
        return $this->repository->crearMulta(
            $proyectoId,
            $usuarioId,
            $unidadPrincipalId,
            $monto,
            $motivo,
        );
    }
}
