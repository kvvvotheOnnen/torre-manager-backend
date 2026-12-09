<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\EspacioReservable;
use Features\Reservas\Domain\Exceptions\ReservaInvalidaException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class ActualizarPrecioReferenciaEspacioUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    public function execute(
        string $espacioId,
        string $proyectoId,
        int $precioReferencia,
    ): EspacioReservable {
        if ($precioReferencia < 0) {
            throw ReservaInvalidaException::porque('El precio de referencia no puede ser negativo.');
        }

        if ($precioReferencia > 100_000_000) {
            throw ReservaInvalidaException::porque('El precio de referencia es demasiado alto.');
        }

        return $this->reservas->actualizarPrecioReferencia(
            $espacioId,
            $proyectoId,
            $precioReferencia,
        );
    }
}
