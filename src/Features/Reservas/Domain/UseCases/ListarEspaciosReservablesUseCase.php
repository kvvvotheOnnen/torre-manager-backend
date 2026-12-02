<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\EspacioReservable;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class ListarEspaciosReservablesUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    /** @return EspacioReservable[] */
    public function execute(string $proyectoId): array
    {
        return array_values(array_filter(
            $this->reservas->listarEspacios($proyectoId),
            static fn (EspacioReservable $espacio): bool => $espacio->reservable(),
        ));
    }
}
