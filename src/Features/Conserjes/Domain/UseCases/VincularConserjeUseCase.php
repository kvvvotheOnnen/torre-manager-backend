<?php

namespace Features\Conserjes\Domain\UseCases;

use Features\Acceso\Domain\Services\PoliticaSeparacionRoles;
use Features\Conserjes\Domain\Entities\Conserje;
use Features\Conserjes\Domain\Exceptions\ConserjeInvalidoException;
use Features\Conserjes\Domain\Exceptions\ConserjeNoEncontradoException;
use Features\Conserjes\Domain\Repositories\ConserjeRepositoryInterface;
use InvalidArgumentException;

final class VincularConserjeUseCase
{
    public function __construct(
        private readonly ConserjeRepositoryInterface $repository,
        private readonly PoliticaSeparacionRoles $politicaSeparacion,
    ) {}

    /**
     * @throws InvalidArgumentException
     * @throws ConserjeNoEncontradoException
     * @throws ConserjeInvalidoException
     */
    public function execute(string $proyectoId, string $email): Conserje
    {
        $email = trim($email);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('El correo electrónico no es válido.');
        }

        $conserje = $this->repository->buscarPorEmail($email);

        if ($conserje === null) {
            throw ConserjeNoEncontradoException::porqueNoExiste();
        }

        if (! $this->politicaSeparacion->puedeSerConserje($conserje->usuarioId())) {
            throw ConserjeInvalidoException::porqueEmailNoEsConserje();
        }

        $rolEnProyecto = $this->repository->rolMembresia($proyectoId, $conserje->usuarioId());

        if ($rolEnProyecto !== null && $rolEnProyecto !== 'conserje') {
            throw ConserjeInvalidoException::porqueMembresiaTieneOtroRol();
        }

        return $this->repository->vincularExistente($proyectoId, $conserje->usuarioId());
    }
}
