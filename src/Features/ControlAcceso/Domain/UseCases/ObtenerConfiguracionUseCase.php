<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\ControlAcceso\Domain\Entities\ConfiguracionControlAcceso;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;

final class ObtenerConfiguracionUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
    ) {}

    public function execute(string $proyectoId): ConfiguracionControlAcceso
    {
        return $this->repositorio->obtenerConfiguracion($proyectoId);
    }
}
