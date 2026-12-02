<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Reservas\Domain\Entities\UnidadReservable;

final class ListarUnidadesReservablesUseCase
{
    public function __construct(
        private readonly VinculoUnidadRepositoryInterface $vinculos,
    ) {}

    /** @return UnidadReservable[] */
    public function execute(string $usuarioId, string $proyectoId): array
    {
        $unidades = [];

        foreach ($this->vinculos->contextosDeUnidades([(int) $proyectoId]) as $contexto) {
            if ($contexto->propietarioId() !== $usuarioId && $contexto->ocupanteId() !== $usuarioId) {
                continue;
            }

            $id = $contexto->unidadPrincipalId();
            $unidades[$id] = new UnidadReservable(
                id: $id,
                identificador: $contexto->identificador(),
            );
        }

        return array_values($unidades);
    }
}
