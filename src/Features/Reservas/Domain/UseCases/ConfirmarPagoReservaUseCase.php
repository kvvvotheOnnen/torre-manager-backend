<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Pagos\Domain\Contracts\PasarelaWebpay;
use Features\Reservas\Domain\Entities\EstadoPagoReserva;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\PagoReserva;
use Features\Reservas\Domain\Events\ReservaPagada;
use Features\Reservas\Domain\Exceptions\PagoReservaInvalidoException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Illuminate\Support\Facades\Event;

final class ConfirmarPagoReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
        private readonly PasarelaWebpay $pasarela,
    ) {}

    public function execute(string $token): PagoReserva
    {
        $pago = $this->reservas->obtenerPagoPorToken($token);

        if ($pago === null) {
            throw PagoReservaInvalidoException::porquePagoNoEncontrado();
        }

        if ($pago->estado() === EstadoPagoReserva::Aprobado) {
            return $pago;
        }

        $resultado = $this->pasarela->confirmar($token);

        if (! $resultado->aprobado()) {
            return $this->reservas->marcarPagoFallido(
                $pago->id(),
                EstadoPagoReserva::Rechazado,
                $resultado,
            );
        }

        $reserva = $this->reservas->obtener($pago->reservaId(), $pago->proyectoId());

        if ($resultado->monto() !== (int) $reserva->monto()) {
            return $this->reservas->marcarPagoFallido(
                $pago->id(),
                EstadoPagoReserva::Rechazado,
                $resultado,
            );
        }

        if ($reserva->estado() !== EstadoReserva::Aprobada
            || $reserva->pagoVencido(now()->toIso8601String())) {
            return $this->reservas->marcarPagoFallido(
                $pago->id(),
                EstadoPagoReserva::Expirado,
                $resultado,
            );
        }

        $aprobado = $this->reservas->marcarPagoAprobado($pago->id(), $resultado);

        Event::dispatch(new ReservaPagada(
            reservaId: $reserva->id(),
            proyectoId: $reserva->proyectoId(),
            espacioNombre: $reserva->espacioNombre(),
            usuarioId: $reserva->usuarioId(),
            fecha: $reserva->fecha(),
            monto: $aprobado->monto(),
        ));

        return $aprobado;
    }
}
