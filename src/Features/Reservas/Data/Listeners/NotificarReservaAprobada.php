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
        $requierePago = ($event->monto ?? 0) > 0;
        $monto = number_format((int) $event->monto, 0, ',', '.');
        $expira = $event->pagoExpiraEn !== null
            ? Carbon::parse($event->pagoExpiraEn)->format('d/m/Y H:i')
            : null;

        $mensaje = $requierePago
            ? sprintf(
                'Tu reserva de %s para el %s fue aprobada. Debes pagar $%s antes del %s para concretarla.',
                $event->espacioNombre,
                $fecha,
                $monto,
                $expira ?? 'plazo indicado',
            )
            : sprintf(
                'Tu reserva de %s para el %s fue aprobada.',
                $event->espacioNombre,
                $fecha,
            );

        $this->crearNotificacion->__invoke([
            'usuario_id' => $event->usuarioId,
            'proyecto_id' => $event->proyectoId,
            'tipo' => 'reservas',
            'titulo' => 'Reserva aprobada',
            'mensaje' => $mensaje,
            'datos' => [
                'reserva_id' => $event->reservaId,
                'monto' => $event->monto,
                'pago_expira_en' => $event->pagoExpiraEn,
                'requiere_pago' => $requierePago,
            ],
        ]);
    }
}
