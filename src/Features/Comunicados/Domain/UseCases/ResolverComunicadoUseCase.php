<?php

namespace Features\Comunicados\Domain\UseCases;

use Features\Comunicados\Domain\Entities\Comunicado;
use Features\Comunicados\Domain\Entities\EstadoComunicado;
use Features\Comunicados\Domain\Exceptions\AccionComunicadoNoPermitidaException;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;

final class ResolverComunicadoUseCase
{
    public function __construct(
        private readonly ComunicadosRepositoryInterface $repository,
    ) {}

    public function execute(string $id, string $proyectoId, string $usuarioId): Comunicado
    {
        $comunicado = $this->repository->obtener($id, $proyectoId, $usuarioId, true);

        if (! $comunicado->esAlerta() || $comunicado->estado() !== EstadoComunicado::Activa) {
            throw AccionComunicadoNoPermitidaException::porqueElTipoNoLoPermite();
        }

        return $this->repository->actualizar($id, $proyectoId, [
            'estado' => EstadoComunicado::Resuelta->value,
            'resuelto_por' => $usuarioId,
            'resuelto_en' => now(),
        ]);
    }
}
