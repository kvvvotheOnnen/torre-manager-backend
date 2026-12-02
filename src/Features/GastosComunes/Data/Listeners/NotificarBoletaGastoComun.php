<?php

namespace Features\GastosComunes\Data\Listeners;

use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\GastosComunes\Domain\Events\BoletaGastoComunGenerada;
use Features\Notificaciones\Domain\UseCases\CrearNotificacionUseCase;

final class NotificarBoletaGastoComun
{
    public function __construct(
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly CrearNotificacionUseCase $crearNotificacion,
    ) {}

    public function handle(BoletaGastoComunGenerada $event): void
    {
        $destinatarios = $this->vinculos->usuariosActualesDeUnidad($event->unidadPrincipalId);

        if ($destinatarios === []) {
            return;
        }

        $mensaje = "Tu gasto común del mes {$event->periodoNombre} ya está disponible en la sección de gasto común!";

        foreach ($destinatarios as $usuarioId) {
            ($this->crearNotificacion)([
                'usuario_id' => $usuarioId,
                'proyecto_id' => $event->proyectoId,
                'tipo' => 'gasto_comun',
                'titulo' => 'Gasto común disponible',
                'mensaje' => $mensaje,
                'datos' => [
                    'periodo' => $event->periodo,
                    'unidad_principal_id' => $event->unidadPrincipalId,
                ],
            ]);
        }
    }
}
