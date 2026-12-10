<?php

namespace Features\SolicitudesResidente\Data\Listeners;

use Features\Acceso\Domain\Repositories\MembresiaProyectoRepositoryInterface;
use Features\Auth\Domain\Entities\Rol;
use Features\Notificaciones\Domain\UseCases\CrearNotificacionUseCase;
use Features\SolicitudesResidente\Domain\Events\SolicitudUnidadCreada;
use Features\SolicitudesResidente\Domain\Repositories\SolicitudResidenteRepositoryInterface;

/**
 * Avisa a los administradores del proyecto destino que un propietario
 * solicitó una unidad.
 */
final class NotificarSolicitudUnidadCreada
{
    public function __construct(
        private readonly MembresiaProyectoRepositoryInterface $membresias,
        private readonly SolicitudResidenteRepositoryInterface $solicitudes,
        private readonly CrearNotificacionUseCase $crearNotificacion,
    ) {}

    public function handle(SolicitudUnidadCreada $event): void
    {
        $solicitud = $this->solicitudes->obtener($event->solicitudId);

        if ($solicitud === null) {
            return;
        }

        $unidad = $solicitud->agrupacion() !== ''
            ? $solicitud->agrupacion().' - '.$solicitud->unidad()
            : $solicitud->unidad();
        $tipo = $event->tipoVinculo === 'arrendatario' ? 'arrendatario' : 'propietario';

        $destinatarios = $this->membresias->usuariosIdsConRoles(
            $event->proyectoId,
            [Rol::Administrador],
        );

        foreach ($destinatarios as $usuarioId) {
            ($this->crearNotificacion)([
                'usuario_id' => $usuarioId,
                'proyecto_id' => $event->proyectoId,
                'tipo' => 'solicitudes',
                'titulo' => 'Nueva solicitud de unidad',
                'mensaje' => sprintf('Un propietario solicitó la unidad %s como %s.', $unidad, $tipo),
                'datos' => ['solicitud_id' => $event->solicitudId],
            ]);
        }
    }
}
