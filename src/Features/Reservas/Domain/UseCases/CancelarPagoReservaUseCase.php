<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\EstadoPagoReserva;
use Features\Reservas\Domain\Entities\PagoReserva;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class CancelarPagoReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    public function execute(string $token): ?PagoReserva
    {
        $pago = $this->reservas->obtenerPagoPorToken($token);

        if ($pago === null) {
            return null;
        }

        if ($pago->estado() === EstadoPagoReserva::Aprobado) {
            return $pago;
        }

        return $this->reservas->marcarPagoFallido(
            $pago->id(),
            EstadoPagoReserva::Cancelado,
        );
    }
}
