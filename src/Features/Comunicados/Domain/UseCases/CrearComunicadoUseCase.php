<?php

namespace Features\Comunicados\Domain\UseCases;

use Features\Comunicados\Domain\Entities\CategoriaComunicado;
use Features\Comunicados\Domain\Entities\Comunicado;
use Features\Comunicados\Domain\Entities\DestinatariosComunicado;
use Features\Comunicados\Domain\Entities\EstadoComunicado;
use Features\Comunicados\Domain\Entities\TipoComunicado;
use Features\Comunicados\Domain\Events\ComunicadoPublicado;
use Features\Comunicados\Domain\Exceptions\ComunicadoInvalidoException;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;

final class CrearComunicadoUseCase
{
    public function __construct(
        private readonly ComunicadosRepositoryInterface $repository,
    ) {}

    public function execute(
        string $proyectoId,
        string $autorId,
        TipoComunicado $tipo,
        string $titulo,
        string $mensaje,
        CategoriaComunicado $categoria,
        DestinatariosComunicado $destinatarios,
        ?string $archivoRuta = null,
        ?string $archivoNombre = null,
        ?string $archivoMime = null,
    ): Comunicado {
        $titulo = trim($titulo);
        $mensaje = trim($mensaje);

        if ($titulo === '') {
            throw ComunicadoInvalidoException::porque('El título es obligatorio.');
        }

        if (mb_strlen($titulo) > 150) {
            throw ComunicadoInvalidoException::porque('El título no puede superar los 150 caracteres.');
        }

        if ($mensaje === '') {
            throw ComunicadoInvalidoException::porque('El mensaje es obligatorio.');
        }

        $esAlerta = $tipo->esAlerta();

        $comunicado = $this->repository->crear([
            'proyecto_id' => $proyectoId,
            'tipo' => $tipo->value,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'categoria' => $categoria->value,
            'destinatarios' => $destinatarios->value,
            'estado' => $esAlerta ? EstadoComunicado::Activa->value : EstadoComunicado::Publicada->value,
            'archivo_ruta' => $archivoRuta,
            'archivo_nombre' => $archivoNombre,
            'archivo_mime' => $archivoMime,
            'requiere_confirmacion' => ! $esAlerta,
            'autor_id' => $autorId,
        ]);

        event(new ComunicadoPublicado(
            comunicadoId: $comunicado->id(),
            proyectoId: $comunicado->proyectoId(),
            tipo: $comunicado->tipo(),
            titulo: $comunicado->titulo(),
            destinatarios: $comunicado->destinatarios(),
            autorId: $comunicado->autorId(),
        ));

        return $comunicado;
    }
}
