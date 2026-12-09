<?php

namespace Features\Reservas\Data\Listeners;

use Features\Notificaciones\Domain\UseCases\CrearNotificacionUseCase;
use Features\Reservas\Domain\Events\ReservaPagada;
use Illuminate\Support\Carbon;

final class NotificarReservaPagada
{
    public function __construct(
        private readonly CrearNotificacionUseCase $crearNotificacion,
    ) {}

    public function handle(ReservaPagada $event): void
    {
        $fecha = Carbon::parse($event->fecha)->format('d/m/Y');
        $monto = number_format($event->monto, 0, ',', '.');

        $this->crearNotificacion->__invoke([
            'usuario_id' => $event->usuarioId,
            'proyecto_id' => $event->proyectoId,
            'tipo' => 'reservas',
            'titulo' => 'Reserva confirmada',
            'mensaje' => sprintf(
                'El pago de $%s fue aprobado y tu reserva de %s para el %s quedó confirmada.',
                $monto,
                $event->espacioNombre,
                $fecha,
            ),
            'datos' => ['reserva_id' => $event->reservaId, 'monto' => $event->monto],
        ]);
    }
}
