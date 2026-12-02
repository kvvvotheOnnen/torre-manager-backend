<?php

namespace Features\Comunicados\Data\Listeners;

use Features\Comunicados\Domain\Events\ComunicadoPublicado;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;
use Features\Notificaciones\Domain\UseCases\CrearNotificacionUseCase;

final class NotificarComunicadoPublicado
{
    public function __construct(
        private readonly ComunicadosRepositoryInterface $comunicados,
        private readonly CrearNotificacionUseCase $crearNotificacion,
    ) {}

    public function __invoke(ComunicadoPublicado $event): void
    {
        $usuarios = $this->comunicados->usuariosDestinatarios(
            $event->proyectoId,
            $event->destinatarios,
            $event->autorId,
        );

        $titulo = $event->tipo->esAlerta()
            ? 'Nueva alerta: '.$event->titulo
            : 'Nueva noticia: '.$event->titulo;

        foreach ($usuarios as $usuarioId) {
            ($this->crearNotificacion)([
                'usuario_id' => $usuarioId,
                'proyecto_id' => $event->proyectoId,
                'tipo' => 'alertas_noticias',
                'titulo' => $titulo,
                'mensaje' => $event->titulo,
                'datos' => [
                    'comunicado_id' => $event->comunicadoId,
                    'tipo_comunicado' => $event->tipo->value,
                ],
            ]);
        }
    }
}
