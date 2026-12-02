<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\ControlAcceso\Domain\Entities\RegistroAcceso;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;

final class ListarBitacoraUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
    ) {}

    /**
     * @param  array{fecha?: string|null, tipo_persona?: string|null, tipo_movimiento?: string|null, unidad_principal_id?: string|null, patente?: string|null, solo_abiertos?: bool}  $filtros
     * @return RegistroAcceso[]
     */
    public function execute(string $proyectoId, array $filtros): array
    {
        return $this->repositorio->listarBitacora($proyectoId, $filtros);
    }
}
