<?php

namespace Features\Reservas\Data\Listeners;

use Features\Notificaciones\Domain\UseCases\CrearNotificacionUseCase;
use Features\Reservas\Domain\Events\ReservaRechazada;
use Illuminate\Support\Carbon;

final class NotificarReservaRechazada
{
    public function __construct(
        private readonly CrearNotificacionUseCase $crearNotificacion,
    ) {}

    public function handle(ReservaRechazada $event): void
    {
        $fecha = Carbon::parse($event->fecha)->format('d/m/Y');

        $this->crearNotificacion->__invoke([
            'usuario_id' => $event->usuarioId,
            'proyecto_id' => $event->proyectoId,
            'tipo' => 'reservas',
            'titulo' => 'Reserva rechazada',
            'mensaje' => sprintf(
                'Tu reserva de %s para el %s fue rechazada: %s',
                $event->espacioNombre,
                $fecha,
                $event->motivoRechazo,
            ),
            'datos' => ['reserva_id' => $event->reservaId],
        ]);
    }
}
