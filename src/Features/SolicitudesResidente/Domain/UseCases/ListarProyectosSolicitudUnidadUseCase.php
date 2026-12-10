<?php

namespace Features\SolicitudesResidente\Domain\UseCases;

use Features\Acceso\Domain\Services\VinculoUnidadService;
use Features\SolicitudesResidente\Domain\Entities\ProyectoRegistro;
use Features\SolicitudesResidente\Domain\Exceptions\SolicitudNoAutorizadaException;
use Features\SolicitudesResidente\Domain\Repositories\RegistroResidenteRepositoryInterface;

/**
 * Proyectos a los que un propietario puede solicitar una unidad adicional.
 */
final class ListarProyectosSolicitudUnidadUseCase
{
    public function __construct(
        private readonly RegistroResidenteRepositoryInterface $registro,
        private readonly VinculoUnidadService $vinculos,
    ) {}

    /** @return ProyectoRegistro[] */
    public function execute(string $usuarioId): array
    {
        if (! $this->vinculos->esPropietarioDeAlgunaUnidad($usuarioId)) {
            throw SolicitudNoAutorizadaException::porqueNoEsPropietario();
        }

        return array_values(array_filter(
            $this->registro->listarProyectosDisponibles(),
            fn (ProyectoRegistro $proyecto): bool => $this->registro->moduloSolicitudesHabilitado($proyecto->id()),
        ));
    }
}
