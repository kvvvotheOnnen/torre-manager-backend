<?php

namespace Features\Votaciones\Domain\Repositories;

use Features\Votaciones\Domain\Entities\EstadoVotacion;
use Features\Votaciones\Domain\Entities\ResumenVotaciones;
use Features\Votaciones\Domain\Entities\Votacion;

interface VotacionesRepositoryInterface
{
    /** @return Votacion[] */
    public function listar(string $proyectoId, ?EstadoVotacion $estado = null): array;

    public function obtenerResumen(string $proyectoId): ResumenVotaciones;

    public function obtener(string $id, string $proyectoId): Votacion;

    /**
     * @param  array{titulo: string, descripcion: string, fecha_inicio: string, fecha_fin: string, opciones: string[]}  $datos
     */
    public function crear(string $proyectoId, string $usuarioId, array $datos): Votacion;

    public function opcionDeVoto(string $votacionId, string $usuarioId): ?string;

    public function opcionPertenece(string $votacionId, string $opcionId): bool;

    public function votar(string $votacionId, string $opcionId, string $usuarioId): void;
}
