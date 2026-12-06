<?php

namespace Features\Acceso\Domain\Services;

use Features\Acceso\Domain\Repositories\MembresiaProyectoRepositoryInterface;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Auth\Domain\Entities\Rol;

/**
 * Mantiene separadas las cuentas de staff (administrador/conserje) de las
 * cuentas de ocupación (propietario/residente).
 *
 * El rol global del usuario indica el tipo de cuenta; las membresías por
 * proyecto siguen siendo la fuente de verdad para autorizar.
 */
final class PoliticaSeparacionRoles
{
    public function __construct(
        private readonly MembresiaProyectoRepositoryInterface $membresias,
        private readonly VinculoUnidadRepositoryInterface $vinculos,
    ) {}

    public function puedeSerAdministrador(string $usuarioId): bool
    {
        return $this->membresias->rolGlobalDeUsuario($usuarioId) === Rol::Administrador
            && ! $this->tieneOcupacion($usuarioId)
            && ! $this->tieneMembresiaActivaConRoles($usuarioId, [Rol::Conserje]);
    }

    public function puedeSerConserje(string $usuarioId): bool
    {
        return $this->membresias->rolGlobalDeUsuario($usuarioId) === Rol::Conserje
            && ! $this->tieneOcupacion($usuarioId)
            && ! $this->tieneMembresiaActivaConRoles($usuarioId, [Rol::Administrador]);
    }

    public function puedeVincularseAUnidad(string $usuarioId): bool
    {
        $rol = $this->membresias->rolGlobalDeUsuario($usuarioId);

        if ($rol === Rol::Administrador || $rol === Rol::Conserje) {
            return false;
        }

        return ! $this->tieneMembresiaActivaConRoles(
            $usuarioId,
            [Rol::Administrador, Rol::Conserje],
        );
    }

    public function tieneOcupacion(string $usuarioId): bool
    {
        return $this->tieneMembresiaActivaConRoles(
            $usuarioId,
            [Rol::Residente, Rol::Propietario],
        )
            || $this->vinculos->tieneVinculosActivos($usuarioId)
            || $this->vinculos->tieneResidenteLegacy($usuarioId);
    }

    /** @param Rol[] $roles */
    private function tieneMembresiaActivaConRoles(string $usuarioId, array $roles): bool
    {
        return $this->membresias->tieneMembresiaActivaConRoles($usuarioId, $roles);
    }
}
