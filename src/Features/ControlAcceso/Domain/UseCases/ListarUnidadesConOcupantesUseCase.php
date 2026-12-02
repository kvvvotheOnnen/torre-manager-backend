<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\ControlAcceso\Domain\Entities\UnidadConOcupantes;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;

final class ListarUnidadesConOcupantesUseCase
{
    public function __construct(
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly ControlAccesoRepositoryInterface $repositorio,
    ) {}

    /** @return UnidadConOcupantes[] */
    public function execute(string $proyectoId): array
    {
        $contextos = $this->vinculos->contextosDeUnidades([$proyectoId]);
        $unidadIds = array_map(
            fn ($contexto): string => $contexto->unidadPrincipalId(),
            $contextos,
        );
        $estacionamientos = $this->repositorio->estacionamientosPorUnidades($proyectoId, $unidadIds);

        return array_map(
            fn ($contexto): UnidadConOcupantes => new UnidadConOcupantes(
                id: $contexto->unidadPrincipalId(),
                identificador: $contexto->identificador(),
                agrupacionNombre: $contexto->agrupacionNombre(),
                propietarioId: $contexto->propietarioId(),
                propietarioNombre: $contexto->propietarioNombre(),
                ocupanteId: $contexto->ocupanteId(),
                ocupanteNombre: $contexto->ocupanteNombre(),
                ocupanteTipo: $contexto->ocupanteTipo(),
                estacionamientos: $estacionamientos[$contexto->unidadPrincipalId()] ?? [],
            ),
            $contextos,
        );
    }
}
