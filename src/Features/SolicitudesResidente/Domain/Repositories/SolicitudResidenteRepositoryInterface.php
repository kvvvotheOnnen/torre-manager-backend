<?php

namespace Features\SolicitudesResidente\Domain\Repositories;

use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\SolicitudesResidente\Domain\Entities\OrigenSolicitud;
use Features\SolicitudesResidente\Domain\Entities\SolicitudResidente;

interface SolicitudResidenteRepositoryInterface
{
    public function obtener(string $id): ?SolicitudResidente;

    /** @return SolicitudResidente[] */
    public function listarPendientes(string $proyectoId): array;

    public function contarPendientes(string $proyectoId): int;

    /** @return SolicitudResidente[] */
    public function listarHistorial(string $proyectoId, int $limite = 100): array;

    /** @return SolicitudResidente[] */
    public function listarPorUsuario(string $usuarioId): array;

    /** Indica si el usuario ya tiene una solicitud pendiente para la unidad. */
    public function existePendiente(string $usuarioId, string $unidadPrincipalId): bool;

    /**
     * Crea una solicitud cuyo principal es un usuario ya registrado.
     * Devuelve el ID de la solicitud.
     */
    public function crearParaUsuarioExistente(
        string $usuarioId,
        string $proyectoId,
        string $unidadPrincipalId,
        TipoVinculo $tipo,
        OrigenSolicitud $origen,
    ): string;

    public function transferirMascotasAUnidad(string $id, string $unidadPrincipalId): void;

    public function marcarAprobada(string $id, string $decididoPorId): void;

    public function marcarRechazada(string $id, string $decididoPorId, string $motivo): void;
}
