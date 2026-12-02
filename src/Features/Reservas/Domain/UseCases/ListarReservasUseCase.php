<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class ListarReservasUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    /** @return Reserva[] */
    public function execute(
        string $proyectoId,
        ?string $fecha = null,
        ?EstadoReserva $estado = null,
        ?string $espacioId = null,
    ): array {
        return $this->reservas->listar($proyectoId, $fecha, $estado, $espacioId);
    }
}
