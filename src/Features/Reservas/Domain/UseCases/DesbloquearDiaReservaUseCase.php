<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\BloqueoReserva;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class DesbloquearDiaReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    public function execute(string $id, string $proyectoId, string $usuarioId): BloqueoReserva
    {
        return $this->reservas->desbloquearBloqueo($id, $proyectoId, $usuarioId);
    }
}
