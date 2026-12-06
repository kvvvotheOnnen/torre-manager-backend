<?php

namespace Features\Conserjes\Domain\UseCases;

use Features\Conserjes\Domain\Entities\Conserje;
use Features\Conserjes\Domain\Repositories\ConserjeRepositoryInterface;

final class ListarConserjesUseCase
{
    public function __construct(
        private readonly ConserjeRepositoryInterface $repository,
    ) {}

    /** @return Conserje[] */
    public function execute(string $proyectoId): array
    {
        return $this->repository->listarPorProyecto($proyectoId);
    }
}
