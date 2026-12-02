<?php

namespace Features\Reservas\Data\Listeners;

use Features\Acceso\Domain\Repositories\MembresiaProyectoRepositoryInterface;
use Features\Auth\Domain\Entities\Rol;
use Features\Notificaciones\Domain\UseCases\CrearNotificacionUseCase;
use Features\Reservas\Domain\Events\ReservaSolicitada;
use Illuminate\Support\Carbon;

final class NotificarReservaPendiente
{
    public function __construct(
        private readonly MembresiaProyectoRepositoryInterface $membresias,
        private readonly CrearNotificacionUseCase $crearNotificacion,
    ) {}

    public function handle(ReservaSolicitada $event): void
    {
        $fecha = Carbon::parse($event->fecha)->format('d/m/Y');
        $destinatarios = $this->membresias->usuariosIdsConRoles(
            $event->proyectoId,
            [Rol::Administrador, Rol::Conserje],
        );

        foreach ($destinatarios as $usuarioId) {
            $this->crearNotificacion->__invoke([
                'usuario_id' => $usuarioId,
                'proyecto_id' => $event->proyectoId,
                'tipo' => 'reservas',
                'titulo' => 'Nueva solicitud de reserva',
                'mensaje' => sprintf(
                    '%s solicitó %s para el %s (unidad %s).',
                    $event->solicitanteNombre,
                    $event->espacioNombre,
                    $fecha,
                    $event->unidadIdentificador,
                ),
                'datos' => ['reserva_id' => $event->reservaId],
            ]);
        }
    }
}
