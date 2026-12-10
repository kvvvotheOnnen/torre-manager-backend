<?php

namespace Features\Acceso\Domain\Services;

use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;

/**
 * Regla única para saber si una unidad puede solicitarse.
 *
 * - Propiedad: la unidad no tiene propietario actual.
 * - Arriendo: la unidad no tiene ocupación actual (arrendatario, residente
 *   o familiar), aunque sí puede tener propietario.
 *
 * Una unidad ocupada no se solicita: el administrador debe liberarla antes
 * con la herramienta de cambio de unidad.
 */
final class DisponibilidadUnidad
{
    /** Tipos de vínculo que un usuario puede solicitar por sí mismo. */
    public const TIPOS_SOLICITABLES = [TipoVinculo::Propietario, TipoVinculo::Arrendatario];

    public function __construct(
        private readonly VinculoUnidadRepositoryInterface $vinculos,
    ) {}

    public function esSolicitable(TipoVinculo $tipo): bool
    {
        return in_array($tipo, self::TIPOS_SOLICITABLES, true);
    }

    public function estaDisponible(string $unidadPrincipalId, TipoVinculo $tipo): bool
    {
        return $this->esSolicitable($tipo)
            && $this->vinculos->estaDisponiblePara($unidadPrincipalId, $tipo);
    }

    /** @return string[] */
    public function idsDisponibles(string $proyectoId, TipoVinculo $tipo): array
    {
        if (! $this->esSolicitable($tipo)) {
            return [];
        }

        return $this->vinculos->idsUnidadesDisponibles($proyectoId, $tipo);
    }
}
