<?php

namespace Features\Acceso\Domain\Repositories;

use Features\Acceso\Domain\Entities\ResidenteSinUnidad;

interface ResidentesSinUnidadRepositoryInterface
{
    /** @return ResidenteSinUnidad[] */
    public function buscarPorEmail(string $emailPrefijo, int $limite = 25): array;

    public function esCandidato(string $usuarioId): bool;

    public function tieneVinculoActivoGlobal(string $usuarioId): bool;

    public function bloquearUsuario(string $usuarioId): bool;
}
