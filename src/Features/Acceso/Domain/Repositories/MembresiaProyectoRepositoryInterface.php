<?php

namespace Features\Acceso\Domain\Repositories;

use Features\Acceso\Domain\Entities\MembresiaProyecto;
use Features\Auth\Domain\Entities\Rol;

interface MembresiaProyectoRepositoryInterface
{
    /** @return MembresiaProyecto[] */
    public function listarPorUsuario(string $usuarioId): array;

    /** @return int[] */
    public function proyectosIds(string $usuarioId): array;

    public function rolEn(string $usuarioId, string $proyectoId): ?Rol;

    public function asegurar(string $proyectoId, string $usuarioId, Rol $rol): MembresiaProyecto;

    /** Rol global heredado del usuario; null si el usuario no existe. */
    public function rolGlobalDeUsuario(string $usuarioId): ?Rol;

    /** Proyecto heredado del usuario (columna legado `usuarios.proyecto_id`). */
    public function proyectoLegacyDeUsuario(string $usuarioId): ?string;

    /** @return int[] */
    public function proyectosPorUnidades(string $usuarioId): array;

    public function tieneUnidadActualEnProyecto(string $usuarioId, string $proyectoId): bool;

    /**
     * Revoca el acceso de ocupación al proyecto si el usuario ya no tiene
     * vínculos vigentes con unidades de ese proyecto: su membresía
     * residente/propietario pasa a inactiva y, si su proyecto legado era
     * este, se limpia. Las membresías de staff no se tocan.
     *
     * Devuelve true si revocó algo.
     */
    public function desactivarSiSinVinculos(string $proyectoId, string $usuarioId): bool;

    /**
     * Indica si el usuario tiene alguna membresía activa con uno de los roles.
     *
     * @param  Rol[]  $roles
     */
    public function tieneMembresiaActivaConRoles(string $usuarioId, array $roles): bool;

    /**
     * Usuarios con membresía activa en el proyecto y alguno de los roles dados.
     *
     * @param  Rol[]  $roles
     * @return string[]
     */
    public function usuariosIdsConRoles(string $proyectoId, array $roles): array;
}
