<?php

namespace Features\Reservas\Data\Listeners;

use Features\Notificaciones\Domain\UseCases\CrearNotificacionUseCase;
use Features\Reservas\Domain\Events\ReservaAprobada;
use Illuminate\Support\Carbon;

final class NotificarReservaAprobada
{
    public function __construct(
        private readonly CrearNotificacionUseCase $crearNotificacion,
    ) {}

    public function handle(ReservaAprobada $event): void
    {
        $fecha = Carbon::parse($event->fecha)->format('d/m/Y');

        $this->crearNotificacion->__invoke([
            'usuario_id' => $event->usuarioId,
            'proyecto_id' => $event->proyectoId,
            'tipo' => 'reservas',
            'titulo' => 'Reserva aprobada',
            'mensaje' => sprintf(
                'Tu reserva de %s para el %s fue aprobada.',
                $event->espacioNombre,
                $fecha,
            ),
            'datos' => ['reserva_id' => $event->reservaId],
        ]);
    }
}
