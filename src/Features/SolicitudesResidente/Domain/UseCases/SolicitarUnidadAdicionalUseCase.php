<?php

namespace Features\SolicitudesResidente\Domain\UseCases;

use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Acceso\Domain\Services\DisponibilidadUnidad;
use Features\Acceso\Domain\Services\PoliticaSeparacionRoles;
use Features\SolicitudesResidente\Domain\Entities\OrigenSolicitud;
use Features\SolicitudesResidente\Domain\Events\SolicitudUnidadCreada;
use Features\SolicitudesResidente\Domain\Exceptions\SolicitudDuplicadaException;
use Features\SolicitudesResidente\Domain\Exceptions\SolicitudInvalidaException;
use Features\SolicitudesResidente\Domain\Exceptions\SolicitudNoAutorizadaException;
use Features\SolicitudesResidente\Domain\Repositories\RegistroResidenteRepositoryInterface;
use Features\SolicitudesResidente\Domain\Repositories\SolicitudResidenteRepositoryInterface;

/**
 * Un propietario ya registrado solicita otra unidad, en el mismo u otro
 * proyecto. La solicitud queda pendiente para el administrador del proyecto
 * destino. Solo se aceptan unidades disponibles: una unidad ocupada debe
 * liberarla primero un administrador.
 */
final class SolicitarUnidadAdicionalUseCase
{
    public function __construct(
        private readonly RegistroResidenteRepositoryInterface $registro,
        private readonly SolicitudResidenteRepositoryInterface $solicitudes,
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly DisponibilidadUnidad $disponibilidad,
        private readonly PoliticaSeparacionRoles $politica,
    ) {}

    public function execute(
        string $usuarioId,
        string $proyectoId,
        string $unidadPrincipalId,
        TipoVinculo $tipo,
    ): string {
        if (! $this->vinculos->esPropietarioDeAlgunaUnidad($usuarioId)
            || ! $this->politica->puedeVincularseAUnidad($usuarioId)) {
            throw SolicitudNoAutorizadaException::porqueNoEsPropietario();
        }

        if (! $this->disponibilidad->esSolicitable($tipo)) {
            throw SolicitudInvalidaException::porque('Solo puedes solicitar una unidad como propietario o arrendatario.');
        }

        if (! $this->registro->proyectoDisponible($proyectoId)
            || ! $this->registro->moduloSolicitudesHabilitado($proyectoId)) {
            throw SolicitudInvalidaException::porque('El proyecto seleccionado no recibe solicitudes.');
        }

        if (! $this->registro->unidadPerteneceAProyecto($unidadPrincipalId, $proyectoId)) {
            throw SolicitudInvalidaException::porque('La unidad seleccionada no pertenece al proyecto.');
        }

        if (! $this->disponibilidad->estaDisponible($unidadPrincipalId, $tipo)) {
            throw SolicitudInvalidaException::porque(
                'La unidad no está disponible. Si te corresponde, pide al administrador que la libere.',
            );
        }

        if ($tipo === TipoVinculo::Arrendatario
            && $this->vinculos->tieneArriendoActivoFueraDe($usuarioId, $unidadPrincipalId)) {
            throw SolicitudInvalidaException::porque('Ya tienes un arriendo activo; solo puedes arrendar una unidad a la vez.');
        }

        if ($this->solicitudes->existePendiente($usuarioId, $unidadPrincipalId)) {
            throw new SolicitudDuplicadaException('Ya tienes una solicitud pendiente para esta unidad.');
        }

        $solicitudId = $this->solicitudes->crearParaUsuarioExistente(
            $usuarioId,
            $proyectoId,
            $unidadPrincipalId,
            $tipo,
            OrigenSolicitud::Propietario,
        );

        event(new SolicitudUnidadCreada(
            solicitudId: $solicitudId,
            proyectoId: $proyectoId,
            unidadPrincipalId: $unidadPrincipalId,
            tipoVinculo: $tipo->value,
        ));

        return $solicitudId;
    }
}
