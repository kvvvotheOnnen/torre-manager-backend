<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class ListarMisReservasUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    /** @return Reserva[] */
    public function execute(string $usuarioId, string $proyectoId): array
    {
        return $this->reservas->listarDeUsuario($usuarioId, $proyectoId);
    }
}
