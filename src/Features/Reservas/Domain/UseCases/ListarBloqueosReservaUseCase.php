<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\BloqueoReserva;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class ListarBloqueosReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    /** @return BloqueoReserva[] */
    public function execute(
        string $proyectoId,
        ?string $espacioId = null,
        ?bool $activo = null,
    ): array {
        return $this->reservas->listarBloqueos($proyectoId, $espacioId, $activo);
    }
}
