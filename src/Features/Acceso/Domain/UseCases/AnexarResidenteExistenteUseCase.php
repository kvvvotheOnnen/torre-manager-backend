<?php

namespace Features\Acceso\Domain\UseCases;

use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\Acceso\Domain\Entities\VinculoUnidad;
use Features\Acceso\Domain\Events\VinculoAsignado;
use Features\Acceso\Domain\Exceptions\ResidenteNoElegibleException;
use Features\Acceso\Domain\Exceptions\ResidenteNoEncontradoException;
use Features\Acceso\Domain\Exceptions\ResidenteYaVinculadoException;
use Features\Acceso\Domain\Exceptions\SeparacionRolesException;
use Features\Acceso\Domain\Exceptions\UnidadNoDisponibleException;
use Features\Acceso\Domain\Exceptions\UnidadOcupadaException;
use Features\Acceso\Domain\Repositories\HistorialCambioUnidadRepositoryInterface;
use Features\Acceso\Domain\Repositories\ResidentesSinUnidadRepositoryInterface;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Acceso\Domain\Services\PoliticaSeparacionRoles;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class AnexarResidenteExistenteUseCase
{
    public function __construct(
        private readonly ResidentesSinUnidadRepositoryInterface $residentes,
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly PoliticaSeparacionRoles $politica,
        private readonly HistorialCambioUnidadRepositoryInterface $historial,
        private readonly AsignarVinculoUnidadUseCase $asignar,
    ) {}

    public function execute(
        string $unidadPrincipalId,
        string $usuarioId,
        string $proyectoId,
        TipoVinculo $tipo,
        string $gestorId,
    ): VinculoUnidad {
        if (! in_array($tipo, [TipoVinculo::Propietario, TipoVinculo::Arrendatario], true)) {
            throw new InvalidArgumentException('El tipo de vínculo debe ser propietario o arrendatario.');
        }

        $vinculo = DB::transaction(function () use (
            $unidadPrincipalId,
            $usuarioId,
            $proyectoId,
            $tipo,
            $gestorId,
        ): VinculoUnidad {
            if (! $this->vinculos->bloquearUnidad($unidadPrincipalId, $proyectoId)) {
                throw UnidadNoDisponibleException::becauseUnitIsMissing();
            }

            if (! $this->residentes->bloquearUsuario($usuarioId)) {
                throw ResidenteNoEncontradoException::porqueNoExiste();
            }

            if (! $this->residentes->esCandidato($usuarioId)) {
                if ($this->residentes->tieneVinculoActivoGlobal($usuarioId)) {
                    throw ResidenteYaVinculadoException::porqueYaTieneUnidad();
                }

                throw ResidenteNoElegibleException::porqueNoEsResidente();
            }

            if (! $this->politica->puedeVincularseAUnidad($usuarioId)) {
                throw SeparacionRolesException::porqueUsuarioEsStaff();
            }

            if ($this->vinculos->tieneVinculoActivoEnUnidad($unidadPrincipalId)) {
                throw UnidadOcupadaException::porqueTieneOcupantesActivos();
            }

            $fecha = now('America/Santiago')->toDateString();

            $vinculo = $this->asignar->execute(
                $unidadPrincipalId,
                $usuarioId,
                $proyectoId,
                $tipo,
                $fecha,
                null,
                false,
            );

            $this->historial->registrar(
                $proyectoId,
                $gestorId,
                'anexar',
                $this->resumen($vinculo),
                $this->datos($vinculo),
            );

            return $vinculo;
        });

        event(new VinculoAsignado(
            vinculoId: $vinculo->id(),
            usuarioId: $vinculo->usuarioId(),
            unidadPrincipalId: $vinculo->unidadPrincipalId(),
            proyectoId: $vinculo->proyectoId(),
            tipoVinculo: $vinculo->tipo()->value,
        ));

        return $vinculo;
    }

    private function resumen(VinculoUnidad $vinculo): string
    {
        $nombre = trim((string) $vinculo->usuarioNombre());

        if ($nombre === '') {
            $nombre = 'Residente';
        }

        return sprintf(
            '%s se anexó a %s como %s.',
            $nombre,
            $this->etiquetaUnidad($vinculo),
            $this->tipoLegible($vinculo->tipo()),
        );
    }

    /** @return array<string, mixed> */
    private function datos(VinculoUnidad $vinculo): array
    {
        return [
            'residente' => [
                'usuario_id' => $vinculo->usuarioId(),
                'nombre' => $vinculo->usuarioNombre(),
                'rut' => $vinculo->usuarioRut(),
                'tipo_vinculo' => $vinculo->tipo()->value,
            ],
            'unidad' => [
                'unidad_principal_id' => $vinculo->unidadPrincipalId(),
                'identificador' => $vinculo->unidadIdentificador(),
                'agrupacion' => $vinculo->agrupacionNombre(),
            ],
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

    private function tipoLegible(TipoVinculo $tipo): string
    {
        return match ($tipo) {
            TipoVinculo::Propietario => 'Propietario',
            TipoVinculo::Arrendatario => 'Arrendatario',
            TipoVinculo::Residente => 'Residente',
            TipoVinculo::Familiar => 'Familiar',
        };
    }
}
