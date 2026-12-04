<?php

namespace Features\Acceso\Domain\UseCases;

use Features\Acceso\Domain\Entities\UnidadConOcupantesActivos;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;

final class ListarUnidadesConOcupantesUseCase
{
    public function __construct(
        private readonly VinculoUnidadRepositoryInterface $vinculos,
    ) {}

    /** @return UnidadConOcupantesActivos[] */
    public function execute(string $proyectoId, ?string $busqueda = null): array
    {
        return $this->vinculos->unidadesConOcupantesActivos($proyectoId, $busqueda);
    }
}
