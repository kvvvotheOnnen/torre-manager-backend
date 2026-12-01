<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\CambioCampoGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoPeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\TipoCambioGastoComun;
use Features\GastosComunes\Domain\Exceptions\ConfiguracionGastoComunInvalidaException;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\GastosComunes\Domain\Services\ComparadorCambiosGastoComun;

final class GuardarPeriodoGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
        private readonly ComparadorCambiosGastoComun $comparador,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws ConfiguracionGastoComunInvalidaException
     */
    public function execute(string $proyectoId, string $periodo, string $usuarioId, array $datos): PeriodoGastoComun
    {
        $actual = $this->repository->obtenerPeriodo($proyectoId, $periodo);

        if ($actual->estado() === EstadoPeriodoGastoComun::Generado) {
            throw ConfiguracionGastoComunInvalidaException::becausePeriodoYaGenerado();
        }

        $guardado = $this->repository->guardarPeriodo($proyectoId, $periodo, $usuarioId, $datos);
        $cambios = $this->comparador->compararPeriodo($actual, $guardado);

        if ($cambios !== []) {
            $this->repository->registrarCambio(
                proyectoId: $proyectoId,
                usuarioId: $usuarioId,
                tipo: TipoCambioGastoComun::Periodo->value,
                resumen: "Actualizó los totales del período {$guardado->periodoNombre()}.",
                datos: [
                    'antes' => $this->comparador->snapshotPeriodo($actual),
                    'despues' => $this->comparador->snapshotPeriodo($guardado),
                    'cambios' => array_map(
                        static fn (CambioCampoGastoComun $cambio): array => $cambio->toArray(),
                        $cambios,
                    ),
                ],
            );
        }

        return $guardado;
    }
}
