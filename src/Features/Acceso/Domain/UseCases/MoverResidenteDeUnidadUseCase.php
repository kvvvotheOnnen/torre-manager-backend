<?php

namespace Features\Acceso\Domain\UseCases;

use Features\Acceso\Domain\Entities\VinculoUnidad;
use Features\Acceso\Domain\Events\VinculoAsignado;
use Features\Acceso\Domain\Events\VinculoCerrado;
use Features\Acceso\Domain\Exceptions\SeparacionRolesException;
use Features\Acceso\Domain\Exceptions\UnidadNoDisponibleException;
use Features\Acceso\Domain\Exceptions\UnidadOcupadaException;
use Features\Acceso\Domain\Exceptions\VinculoNoEncontradoException;
use Features\Acceso\Domain\Exceptions\VinculoNoModificableException;
use Features\Acceso\Domain\Repositories\HistorialCambioUnidadRepositoryInterface;
use Features\Acceso\Domain\Repositories\MembresiaProyectoRepositoryInterface;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Acceso\Domain\Services\PoliticaSeparacionRoles;
use Features\Auth\Domain\Entities\Rol;
use Features\Paqueteria\Domain\Repositories\PaqueteriaRepositoryInterface;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class MoverResidenteDeUnidadUseCase
{
    public function __construct(
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly MembresiaProyectoRepositoryInterface $membresias,
        private readonly PoliticaSeparacionRoles $politica,
        private readonly HistorialCambioUnidadRepositoryInterface $historial,
        private readonly ReservasRepositoryInterface $reservas,
        private readonly PaqueteriaRepositoryInterface $paqueteria,
    ) {}

    public function execute(
        string $vinculoId,
        string $unidadDestinoId,
        string $proyectoId,
        string $gestorId,
    ): VinculoUnidad {
        $vinculo = $this->vinculos->obtener($vinculoId);

        if ($vinculo === null || $vinculo->proyectoId() !== $proyectoId) {
            throw VinculoNoEncontradoException::becauseVinculoIsMissing();
        }

        $unidadOrigenId = $vinculo->unidadPrincipalId();

        if ($unidadOrigenId === $unidadDestinoId) {
            throw VinculoNoModificableException::porqueEsLaMismaUnidad();
        }

        $unidadesABloquear = [$unidadOrigenId, $unidadDestinoId];
        sort($unidadesABloquear, SORT_NUMERIC);

        [$nuevo, $anterior] = DB::transaction(function () use (
            $vinculoId,
            $unidadOrigenId,
            $unidadDestinoId,
            $proyectoId,
            $gestorId,
            $unidadesABloquear,
        ): array {
            foreach ($unidadesABloquear as $unidadId) {
                if (! $this->vinculos->bloquearUnidad($unidadId, $proyectoId)) {
                    throw UnidadNoDisponibleException::becauseUnitIsMissing();
                }
            }

            $actual = $this->vinculos->obtener($vinculoId);

            if ($actual === null || $actual->proyectoId() !== $proyectoId) {
                throw VinculoNoEncontradoException::becauseVinculoIsMissing();
            }

            if (! $actual->esActual()) {
                throw VinculoNoModificableException::porqueNoEstaActivo();
            }

            if (! $actual->tipo()->esOcupacion()) {
                throw VinculoNoModificableException::porqueNoEsOcupacion();
            }

            if ($actual->unidadPrincipalId() !== $unidadOrigenId) {
                throw VinculoNoModificableException::porqueNoEstaActivo();
            }

            if ($this->vinculos->tieneOcupacionActiva($unidadDestinoId)) {
                throw UnidadOcupadaException::porqueTieneOcupantesActivos();
            }

            if (! $this->politica->puedeVincularseAUnidad($actual->usuarioId())) {
                throw SeparacionRolesException::porqueUsuarioEsStaff();
            }

            $fecha = now()->toDateString();

            $this->membresias->asegurar($proyectoId, $actual->usuarioId(), Rol::Residente);

            $this->vinculos->cerrar($vinculoId, $fecha);

            $nuevo = $this->vinculos->crear(
                $unidadDestinoId,
                $actual->usuarioId(),
                $actual->tipo(),
                $fecha,
            );

            $this->vinculos->resincronizarOcupanteLegacy($unidadOrigenId);
            $this->vinculos->resincronizarOcupanteLegacy($unidadDestinoId);

            $reservasReasignadas = $this->reservas->reasignarUnidadDeReservasFuturas(
                $proyectoId,
                $actual->usuarioId(),
                $unidadOrigenId,
                $unidadDestinoId,
                now()->toDateString(),
            );

            $paquetesReasignados = $this->paqueteria->reasignarUnidadDePaquetesPendientes(
                $proyectoId,
                $actual->usuarioId(),
                $unidadOrigenId,
                $unidadDestinoId,
            );

            $this->historial->registrar(
                $proyectoId,
                $gestorId,
                'mover',
                $this->resumenMovimiento($actual, $nuevo),
                $this->datosMovimiento(
                    $actual,
                    $nuevo,
                    $reservasReasignadas,
                    $paquetesReasignados,
                ),
            );

            return [$nuevo, $actual];
        });

        event(new VinculoCerrado(
            vinculoId: $anterior->id(),
            usuarioId: $anterior->usuarioId(),
            unidadPrincipalId: $anterior->unidadPrincipalId(),
            proyectoId: $anterior->proyectoId(),
            tipoVinculo: $anterior->tipo()->value,
        ));

        event(new VinculoAsignado(
            vinculoId: $nuevo->id(),
            usuarioId: $nuevo->usuarioId(),
            unidadPrincipalId: $nuevo->unidadPrincipalId(),
            proyectoId: $nuevo->proyectoId(),
            tipoVinculo: $nuevo->tipo()->value,
        ));

        return $nuevo;
    }

    private function resumenMovimiento(VinculoUnidad $anterior, VinculoUnidad $nuevo): string
    {
        $nombre = trim((string) $anterior->usuarioNombre());

        if ($nombre === '') {
            $nombre = 'Residente';
        }

        return sprintf(
            '%s se movió de %s a %s.',
            $nombre,
            $this->etiquetaUnidad($anterior),
            $this->etiquetaUnidad($nuevo),
        );
    }

    /**
     * @param  string[]  $reservasReasignadas
     * @param  string[]  $paquetesReasignados
     * @return array<string, mixed>
     */
    private function datosMovimiento(
        VinculoUnidad $anterior,
        VinculoUnidad $nuevo,
        array $reservasReasignadas,
        array $paquetesReasignados,
    ): array {
        return [
            'residente' => [
                'usuario_id' => $anterior->usuarioId(),
                'nombre' => $anterior->usuarioNombre(),
                'rut' => $anterior->usuarioRut(),
                'tipo_vinculo' => $anterior->tipo()->value,
            ],
            'origen' => $this->datosUnidad($anterior),
            'destino' => $this->datosUnidad($nuevo),
            'vinculo_origen_id' => $anterior->id(),
            'vinculo_destino_id' => $nuevo->id(),
            'reasignaciones' => [
                'reservas' => [
                    'cantidad' => count($reservasReasignadas),
                    'ids' => $reservasReasignadas,
                ],
                'paquetes' => [
                    'cantidad' => count($paquetesReasignados),
                    'ids' => $paquetesReasignados,
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function datosUnidad(VinculoUnidad $vinculo): array
    {
        return [
            'unidad_principal_id' => $vinculo->unidadPrincipalId(),
            'identificador' => $vinculo->unidadIdentificador(),
            'agrupacion' => $vinculo->agrupacionNombre(),
        ];
    }

    private function etiquetaUnidad(VinculoUnidad $vinculo): string
    {
        $partes = array_values(array_filter([
            $vinculo->agrupacionNombre(),
            $vinculo->unidadIdentificador(),
        ], static fn (?string $parte): bool => $parte !== null && trim($parte) !== ''));

        return $partes === [] ? 'Unidad sin identificar' : implode(' · ', $partes);
    }
}
