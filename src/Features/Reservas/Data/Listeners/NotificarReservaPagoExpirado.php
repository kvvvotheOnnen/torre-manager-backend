<?php

namespace Features\Reservas\Data\Listeners;

use Features\Notificaciones\Domain\UseCases\CrearNotificacionUseCase;
use Features\Reservas\Domain\Events\ReservaPagoExpirado;
use Illuminate\Support\Carbon;

final class NotificarReservaPagoExpirado
{
    public function __construct(
        private readonly CrearNotificacionUseCase $crearNotificacion,
    ) {}

    public function handle(ReservaPagoExpirado $event): void
    {
        $fecha = Carbon::parse($event->fecha)->format('d/m/Y');

        $this->crearNotificacion->__invoke([
            'usuario_id' => $event->usuarioId,
            'proyecto_id' => $event->proyectoId,
            'tipo' => 'reservas',
            'titulo' => 'Reserva liberada por falta de pago',
            'mensaje' => sprintf(
                'El plazo para pagar tu reserva de %s para el %s venció. El día quedó disponible para otro residente.',
                $event->espacioNombre,
                $fecha,
            ),
            'datos' => ['reserva_id' => $event->reservaId],
        ]);
    }
}
