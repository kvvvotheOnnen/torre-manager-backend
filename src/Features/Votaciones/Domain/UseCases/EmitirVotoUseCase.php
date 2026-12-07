<?php

namespace Features\Votaciones\Domain\UseCases;

use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Votaciones\Domain\Exceptions\NoEsPropietarioException;
use Features\Votaciones\Domain\Exceptions\OpcionVotacionInvalidaException;
use Features\Votaciones\Domain\Exceptions\VotacionNoActivaException;
use Features\Votaciones\Domain\Exceptions\VotoDuplicadoException;
use Features\Votaciones\Domain\Repositories\VotacionesRepositoryInterface;

final class EmitirVotoUseCase
{
    public function __construct(
        private readonly VotacionesRepositoryInterface $repository,
        private readonly VinculoUnidadRepositoryInterface $vinculos,
    ) {}

    /**
     * @throws \Features\Votaciones\Domain\Exceptions\VotacionNoEncontradaException
     * @throws VotacionNoActivaException
     * @throws OpcionVotacionInvalidaException
     * @throws NoEsPropietarioException
     * @throws VotoDuplicadoException
     */
    public function execute(
        string $usuarioId,
        string $proyectoId,
        string $votacionId,
        string $opcionId,
    ): void {
        $votacion = $this->repository->obtener($votacionId, $proyectoId);

        if (! $votacion->estado()->permiteVotar()) {
            throw VotacionNoActivaException::porqueNoEstaActiva();
        }

        if (! $this->repository->opcionPertenece($votacionId, $opcionId)) {
            throw OpcionVotacionInvalidaException::porqueNoPertenece();
        }

        if (! $this->esPropietario($usuarioId, $proyectoId)) {
            throw NoEsPropietarioException::porqueNoTieneVinculoPropietario();
        }

        if ($this->repository->opcionDeVoto($votacionId, $usuarioId) !== null) {
            throw VotoDuplicadoException::porqueYaVoto();
        }

        $this->repository->votar($votacionId, $opcionId, $usuarioId);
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
