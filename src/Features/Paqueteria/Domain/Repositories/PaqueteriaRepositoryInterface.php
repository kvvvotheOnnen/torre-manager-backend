<?php

namespace Features\Paqueteria\Domain\Repositories;

use Features\Paqueteria\Domain\Entities\Paquete;

interface PaqueteriaRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function registrar(array $datos): Paquete;

    public function obtenerPorId(string $paqueteId): ?Paquete;

    /**
     * Todos los paquetes del proyecto (gestión: administrador, conserje).
     *
     * @return Paquete[]
     */
    public function listarDelProyecto(string $proyectoId): array;

    /**
     * Paquetes de un residente en el proyecto: los de sus unidades con
     * vínculo vigente y los dirigidos a él.
     *
     * @return Paquete[]
     */
    public function listarDelResidente(string $usuarioId, string $proyectoId): array;

    public function contarPendientes(string $proyectoId): int;

    public function marcarRetirado(string $paqueteId, string $retiradoPorNombre): Paquete;

    /**
     * Reasigna los paquetes pendientes del residente desde una unidad de
     * origen a una unidad de destino.
     *
     * @return string[] IDs de paquetes reasignados
     */
    public function reasignarUnidadDePaquetesPendientes(
        string $proyectoId,
        string $usuarioId,
        string $unidadOrigenId,
        string $unidadDestinoId,
    ): array;

    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws PaqueteNoEncontradoException
     */
    public function actualizar(string $paqueteId, array $datos): Paquete;
}
