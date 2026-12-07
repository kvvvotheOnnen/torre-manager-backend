<?php

namespace Features\Votaciones\Domain\UseCases;

use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Votaciones\Domain\Entities\EstadoVotacion;
use Features\Votaciones\Domain\Entities\Votacion;
use Features\Votaciones\Domain\Repositories\VotacionesRepositoryInterface;

final class ListarVotacionesUseCase
{
    public function __construct(
        private readonly VotacionesRepositoryInterface $repository,
        private readonly VinculoUnidadRepositoryInterface $vinculos,
    ) {}

    /** @return Votacion[] */
    public function execute(
        string $usuarioId,
        string $proyectoId,
        bool $puedeGestionar,
        ?EstadoVotacion $estado = null,
    ): array {
        $esPropietario = $this->esPropietario($usuarioId, $proyectoId);

        return array_map(
            fn (Votacion $votacion): Votacion => $this->contextualizar(
                $votacion,
                $usuarioId,
                $puedeGestionar,
                $esPropietario,
            ),
            $this->repository->listar($proyectoId, $estado),
        );
    }

    public function obtener(
        string $usuarioId,
        string $proyectoId,
        bool $puedeGestionar,
        string $votacionId,
    ): Votacion {
        return $this->contextualizar(
            $this->repository->obtener($votacionId, $proyectoId),
            $usuarioId,
            $puedeGestionar,
            $this->esPropietario($usuarioId, $proyectoId),
        );
    }

    private function contextualizar(
        Votacion $votacion,
        string $usuarioId,
        bool $puedeGestionar,
        bool $esPropietario,
    ): Votacion {
        $miOpcionId = $this->repository->opcionDeVoto($votacion->id(), $usuarioId);
        $yaVoto = $miOpcionId !== null;

        $puedeVotar = ! $puedeGestionar
            && $votacion->estado()->permiteVotar()
            && $esPropietario
            && ! $yaVoto;

        $resultados = ($puedeGestionar || $votacion->estado()->estaCerrada())
            ? $votacion->resultados()
            : null;

        return $votacion->conContexto(
            puedeVotar: $puedeVotar,
            yaVoto: $yaVoto,
            miOpcionId: $miOpcionId,
            resultados: $resultados,
        );
    }

    private function esPropietario(string $usuarioId, string $proyectoId): bool
    {
        foreach ($this->vinculos->listarPorUsuario($usuarioId, $proyectoId) as $vinculo) {
            if ($vinculo->esActual() && $vinculo->tipo() === TipoVinculo::Propietario) {
                return true;
            }
        }

        return false;
    }
}
