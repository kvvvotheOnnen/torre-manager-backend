<?php

namespace Features\SolicitudesResidente\Domain\UseCases;

use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\Acceso\Domain\Services\DisponibilidadUnidad;
use Features\Acceso\Domain\Services\VinculoUnidadService;
use Features\SolicitudesResidente\Domain\Entities\UnidadRegistro;
use Features\SolicitudesResidente\Domain\Exceptions\SolicitudInvalidaException;
use Features\SolicitudesResidente\Domain\Exceptions\SolicitudNoAutorizadaException;
use Features\SolicitudesResidente\Domain\Repositories\RegistroResidenteRepositoryInterface;

/**
 * Unidades de un proyecto que un propietario puede solicitar con el tipo de
 * vínculo indicado. Las unidades ocupadas no se listan.
 */
final class ListarUnidadesDisponiblesUseCase
{
    public function __construct(
        private readonly RegistroResidenteRepositoryInterface $registro,
        private readonly VinculoUnidadService $vinculos,
        private readonly DisponibilidadUnidad $disponibilidad,
    ) {}

    /** @return UnidadRegistro[] */
    public function execute(string $usuarioId, string $proyectoId, TipoVinculo $tipo): array
    {
        if (! $this->vinculos->esPropietarioDeAlgunaUnidad($usuarioId)) {
            throw SolicitudNoAutorizadaException::porqueNoEsPropietario();
        }

        if (! $this->disponibilidad->esSolicitable($tipo)) {
            throw SolicitudInvalidaException::porque('Solo puedes solicitar una unidad como propietario o arrendatario.');
        }

        if (! $this->registro->proyectoDisponible($proyectoId)
            || ! $this->registro->moduloSolicitudesHabilitado($proyectoId)) {
            throw SolicitudInvalidaException::porque('El proyecto seleccionado no recibe solicitudes.');
        }

        $disponibles = array_flip($this->disponibilidad->idsDisponibles($proyectoId, $tipo));

        return array_values(array_filter(
            $this->registro->listarUnidades($proyectoId),
            static fn (UnidadRegistro $unidad): bool => isset($disponibles[$unidad->id()]),
        ));
    }
}
