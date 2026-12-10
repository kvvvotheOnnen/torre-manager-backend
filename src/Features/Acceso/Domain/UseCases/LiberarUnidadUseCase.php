<?php

namespace Features\Acceso\Domain\UseCases;

use Features\Acceso\Domain\Entities\VinculoUnidad;
use Features\Acceso\Domain\Events\VinculoCerrado;
use Features\Acceso\Domain\Exceptions\UnidadNoDisponibleException;
use Features\Acceso\Domain\Repositories\HistorialCambioUnidadRepositoryInterface;
use Features\Acceso\Domain\Repositories\MembresiaProyectoRepositoryInterface;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class LiberarUnidadUseCase
{
    public function __construct(
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly HistorialCambioUnidadRepositoryInterface $historial,
        private readonly MembresiaProyectoRepositoryInterface $membresias,
    ) {}

    public function execute(
        string $unidadPrincipalId,
        string $proyectoId,
        string $gestorId,
    ): int {
        /** @var VinculoUnidad[] $cerrados */
        $cerrados = DB::transaction(function () use (
            $unidadPrincipalId,
            $proyectoId,
            $gestorId,
        ): array {
            if (! $this->vinculos->bloquearUnidad($unidadPrincipalId, $proyectoId)) {
                throw UnidadNoDisponibleException::becauseUnitIsMissing();
            }

            $cerrados = $this->vinculos->cerrarOcupacionesActivasDeUnidad(
                $unidadPrincipalId,
                now()->toDateString(),
            );

            $this->vinculos->resincronizarOcupanteLegacy($unidadPrincipalId);

            // Quien ya no ocupa ni posee nada en el proyecto deja de acceder a él.
            foreach ($cerrados as $vinculo) {
                $this->membresias->desactivarSiSinVinculos($proyectoId, $vinculo->usuarioId());
            }

            if ($cerrados !== []) {
                $this->historial->registrar(
                    $proyectoId,
                    $gestorId,
                    'liberar',
                    $this->resumenLiberacion($cerrados),
                    $this->datosLiberacion($cerrados),
                );
            }

            return $cerrados;
        });

        foreach ($cerrados as $vinculo) {
            event(new VinculoCerrado(
                vinculoId: $vinculo->id(),
                usuarioId: $vinculo->usuarioId(),
                unidadPrincipalId: $vinculo->unidadPrincipalId(),
                proyectoId: $vinculo->proyectoId(),
                tipoVinculo: $vinculo->tipo()->value,
            ));
        }

        return count($cerrados);
    }

    /** @param VinculoUnidad[] $cerrados */
    private function resumenLiberacion(array $cerrados): string
    {
        $cantidad = count($cerrados);
        $etiqueta = $cerrados === []
            ? 'Unidad sin identificar'
            : $this->etiquetaUnidad($cerrados[0]);

        return sprintf(
            'Unidad %s liberada (%d ocupante%s).',
            $etiqueta,
            $cantidad,
            $cantidad === 1 ? '' : 's',
        );
    }

    /** @param VinculoUnidad[] $cerrados */
    private function datosLiberacion(array $cerrados): array
    {
        $primero = $cerrados[0];

        return [
            'unidad' => [
                'unidad_principal_id' => $primero->unidadPrincipalId(),
                'identificador' => $primero->unidadIdentificador(),
                'agrupacion' => $primero->agrupacionNombre(),
            ],
            'ocupantes' => array_map(
                static fn (VinculoUnidad $vinculo): array => [
                    'vinculo_id' => $vinculo->id(),
                    'usuario_id' => $vinculo->usuarioId(),
                    'nombre' => $vinculo->usuarioNombre(),
                    'rut' => $vinculo->usuarioRut(),
                    'tipo_vinculo' => $vinculo->tipo()->value,
                ],
                $cerrados,
            ),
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
