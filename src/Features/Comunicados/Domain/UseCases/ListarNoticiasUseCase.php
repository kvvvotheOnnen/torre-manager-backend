<?php

namespace Features\Comunicados\Domain\UseCases;

use Features\Comunicados\Domain\Entities\CategoriaComunicado;
use Features\Comunicados\Domain\Entities\Comunicado;
use Features\Comunicados\Domain\Entities\EstadoComunicado;
use Features\Comunicados\Domain\Entities\TipoComunicado;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;

final class ListarNoticiasUseCase
{
    public function __construct(
        private readonly ComunicadosRepositoryInterface $repository,
    ) {}

    /**
     * @return Comunicado[]
     */
    public function execute(
        string $proyectoId,
        string $usuarioId,
        bool $esGestor,
        ?CategoriaComunicado $categoria = null,
    ): array {
        $noticias = $this->repository->listar(
            proyectoId: $proyectoId,
            usuarioId: $usuarioId,
            esGestor: $esGestor,
            tipo: TipoComunicado::Noticia,
            estado: EstadoComunicado::Publicada,
            categoria: $categoria,
        );

        if (! $esGestor) {
            $this->repository->registrarLecturas(
                array_map(fn (Comunicado $noticia): string => $noticia->id(), $noticias),
                $usuarioId,
                $proyectoId,
            );
        }

        return $noticias;
    }
}
