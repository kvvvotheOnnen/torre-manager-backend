<?php

namespace Features\Acceso\Domain\UseCases;

use Features\Acceso\Domain\Entities\VinculoUnidad;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;

final class ListarOcupantesConUnidadUseCase
{
    public function __construct(
        private readonly VinculoUnidadRepositoryInterface $vinculos,
    ) {}

    /** @return VinculoUnidad[] */
    public function execute(string $proyectoId, ?string $busqueda = null): array
    {
        return $this->vinculos->listarOcupacionesActivasPorProyecto($proyectoId, $busqueda);
    }
}
