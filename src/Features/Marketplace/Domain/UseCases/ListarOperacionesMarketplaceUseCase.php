<?php

namespace Features\Marketplace\Domain\UseCases;

use Features\Marketplace\Domain\Entities\PublicacionMarketplace;
use Features\Marketplace\Domain\Repositories\MarketplaceRepositoryInterface;

final class ListarOperacionesMarketplaceUseCase
{
    public function __construct(
        private readonly MarketplaceRepositoryInterface $repository,
    ) {}

    /**
     * Publicaciones en estados finales (vendida, retirada o eliminada) de
     * todos los usuarios del proyecto, incluidas las del administrador.
     *
     * @return PublicacionMarketplace[]
     */
    public function execute(string $proyectoId): array
    {
        return $this->repository->listarOperaciones($proyectoId);
    }
}
