<?php

namespace Features\ControlAcceso\Domain\Services;

use Features\ControlAcceso\Domain\Entities\Estacionamiento;
use Features\ControlAcceso\Domain\Exceptions\EstacionamientoNoDisponibleException;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;

final class EstacionamientoService
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
    ) {}

    public function asignarParaVisita(
        string $proyectoId,
        ?string $estacionamientoId,
    ): Estacionamiento {
        $estacionamientos = array_values(array_filter(
            $this->repositorio->listarEstacionamientos($proyectoId),
            fn (Estacionamiento $estacionamiento): bool => $estacionamiento->esDeVisita(),
        ));

        if ($estacionamientoId !== null) {
            foreach ($estacionamientos as $estacionamiento) {
                if ($estacionamiento->id() === $estacionamientoId) {
                    if (! $estacionamiento->disponible()) {
                        throw EstacionamientoNoDisponibleException::porqueEstaOcupado();
                    }

                    return $estacionamiento;
                }
            }

            throw EstacionamientoNoDisponibleException::porqueNoCorresponde();
        }

        foreach ($estacionamientos as $estacionamiento) {
            if ($estacionamiento->disponible()) {
                return $estacionamiento;
            }
        }

        throw EstacionamientoNoDisponibleException::porqueNoHayEspacios();
    }

    public function asignarParaResidente(
        string $proyectoId,
        string $unidadPrincipalId,
        ?string $estacionamientoId,
    ): ?Estacionamiento {
        $estacionamientos = $this->repositorio->listarEstacionamientosDeUnidad(
            $proyectoId,
            $unidadPrincipalId,
        );

        if ($estacionamientoId !== null) {
            foreach ($estacionamientos as $estacionamiento) {
                if ($estacionamiento->id() === $estacionamientoId) {
                    if (! $estacionamiento->disponible()) {
                        throw EstacionamientoNoDisponibleException::porqueEstaOcupado();
                    }

                    return $estacionamiento;
                }
            }

            throw EstacionamientoNoDisponibleException::porqueNoCorresponde();
        }

        foreach ($estacionamientos as $estacionamiento) {
            if ($estacionamiento->disponible()) {
                return $estacionamiento;
            }
        }

        return null;
    }
}
