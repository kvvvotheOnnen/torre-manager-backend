<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\ControlAcceso\Domain\Entities\EstadoVisita;
use Features\ControlAcceso\Domain\Entities\Visita;
use Features\ControlAcceso\Domain\Exceptions\AccionControlAccesoNoPermitidaException;
use Features\ControlAcceso\Domain\Exceptions\VisitaNoEncontradaException;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;

final class CancelarVisitaUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
    ) {}

    public function execute(string $id, string $proyectoId, string $usuarioId): Visita
    {
        $visita = $this->repositorio->obtenerVisita($id, $proyectoId);

        if ($visita === null) {
            throw VisitaNoEncontradaException::porqueNoExiste();
        }

        if (! $visita->esDeUsuario($usuarioId)) {
            throw AccionControlAccesoNoPermitidaException::porqueNoEsSuVisita();
        }

        if (! $visita->puedeCancelar()) {
            throw AccionControlAccesoNoPermitidaException::porqueNoPuedeCancelar();
        }

        return $this->repositorio->actualizarVisita($id, $proyectoId, [
            'estado' => EstadoVisita::Cancelada->value,
        ]);
    }
}
