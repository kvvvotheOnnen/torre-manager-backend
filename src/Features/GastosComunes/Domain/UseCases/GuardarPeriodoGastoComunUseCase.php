<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\EstadoPeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\TipoCambioGastoComun;
use Features\GastosComunes\Domain\Exceptions\ConfiguracionGastoComunInvalidaException;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class GuardarPeriodoGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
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

        $this->repository->registrarCambio(
            proyectoId: $proyectoId,
            usuarioId: $usuarioId,
            tipo: TipoCambioGastoComun::Periodo->value,
            resumen: "Actualizó los totales del período {$guardado->periodoNombre()}.",
            datos: [
                'periodo' => $periodo,
                'total_gastos_ordinarios' => $guardado->totalGastosOrdinarios(),
                'total_gastos_extraordinarios' => $guardado->totalGastosExtraordinarios(),
            ],
        );

        return $guardado;
    }
}
