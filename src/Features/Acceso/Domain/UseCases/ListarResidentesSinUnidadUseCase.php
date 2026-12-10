<?php

namespace Features\Acceso\Domain\UseCases;

use Features\Acceso\Domain\Entities\ResidenteSinUnidad;
use Features\Acceso\Domain\Repositories\ResidentesSinUnidadRepositoryInterface;

final class ListarResidentesSinUnidadUseCase
{
    public function __construct(
        private readonly ResidentesSinUnidadRepositoryInterface $residentes,
    ) {}

    /** @return ResidenteSinUnidad[] */
    public function execute(string $email, int $limite = 25): array
    {
        $email = trim($email);

        if (mb_strlen($email) < 3) {
            return [];
        }

        return $this->residentes->buscarPorEmail($email, $limite);
    }
}
