<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\ControlAcceso\Domain\Entities\ConfiguracionControlAcceso;
use Features\ControlAcceso\Domain\Exceptions\ControlAccesoInvalidoException;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;

final class ActualizarConfiguracionUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
    ) {}

    public function execute(string $proyectoId, string $horaLimite, int $minutosTolerancia): ConfiguracionControlAcceso
    {
        if (! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $horaLimite)) {
            throw ControlAccesoInvalidoException::porque('La hora límite debe tener formato HH:MM.');
        }

        if ($minutosTolerancia < 0 || $minutosTolerancia > 120) {
            throw ControlAccesoInvalidoException::porque('La tolerancia debe estar entre 0 y 120 minutos.');
        }

        return $this->repositorio->guardarConfiguracion($proyectoId, $horaLimite, $minutosTolerancia);
    }
}
