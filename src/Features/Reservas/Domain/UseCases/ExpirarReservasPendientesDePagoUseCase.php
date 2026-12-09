<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Events\ReservaPagoExpirado;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Illuminate\Support\Facades\Event;

final class ExpirarReservasPendientesDePagoUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    /** @return int Cantidad de reservas expiradas. */
    public function execute(): int
    {
        $expiradas = $this->reservas->expirarPagosVencidos(now()->toIso8601String());

        foreach ($expiradas as $reserva) {
            Event::dispatch(new ReservaPagoExpirado(
                reservaId: $reserva->id(),
                proyectoId: $reserva->proyectoId(),
                espacioNombre: $reserva->espacioNombre(),
                usuarioId: $reserva->usuarioId(),
                fecha: $reserva->fecha(),
            ));
        }

        return count($expiradas);
    }
}
