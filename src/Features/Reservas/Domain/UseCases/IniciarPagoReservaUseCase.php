<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Pagos\Domain\Contracts\PasarelaWebpay;
use Features\Reservas\Domain\Entities\EstadoPagoReserva;
use Features\Reservas\Domain\Entities\PagoReservaIniciado;
use Features\Reservas\Domain\Exceptions\PagoReservaInvalidoException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Illuminate\Support\Str;
use Throwable;

final class IniciarPagoReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
        private readonly PasarelaWebpay $pasarela,
    ) {}

    public function execute(
        string $reservaId,
        string $proyectoId,
        string $usuarioId,
    ): PagoReservaIniciado {
        $reserva = $this->reservas->obtenerReservaPagable($reservaId, $proyectoId, $usuarioId);

        $buyOrder = 'RS'.strtoupper(Str::random(20));
        $sessionId = 'S'.Str::random(40);
        $monto = (int) $reserva->monto();

        $pago = $this->reservas->crearPagoIniciado(
            reservaId: $reserva->id(),
            proyectoId: $proyectoId,
            usuarioId: $usuarioId,
            buyOrder: $buyOrder,
            sessionId: $sessionId,
            monto: $monto,
        );

        try {
            $transaccion = $this->pasarela->iniciar(
                $buyOrder,
                $sessionId,
                $monto,
                (string) (config('transbank.return_url_reservas')
                    ?: url('/api/pagos/reservas/retorno')),
            );
        } catch (Throwable $exception) {
            $this->reservas->marcarPagoFallido(
                $pago->id(),
                EstadoPagoReserva::Rechazado,
            );

            throw $exception;
        }

        $this->reservas->actualizarPagoToken(
            $pago->id(),
            $transaccion->token(),
            $transaccion->url(),
        );

        return new PagoReservaIniciado(
            pagoId: $pago->id(),
            token: $transaccion->token(),
            urlWebpay: $transaccion->url(),
            monto: $monto,
        );
    }
}
