<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\CambioCampoGastoComun;
use Features\GastosComunes\Domain\Entities\ConfiguracionGastoComun;
use Features\GastosComunes\Domain\Entities\TipoCambioGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\GastosComunes\Domain\Services\ComparadorCambiosGastoComun;

final class GuardarConfiguracionGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
        private readonly ComparadorCambiosGastoComun $comparador,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function execute(string $proyectoId, string $usuarioId, array $datos): ConfiguracionGastoComun
    {
        $antes = $this->repository->obtenerConfiguracion($proyectoId);
        $despues = $this->repository->guardarConfiguracion($proyectoId, $usuarioId, $datos);
        $cambios = $this->comparador->compararConfiguracion($antes, $despues);

        if ($cambios !== []) {
            $this->repository->registrarCambio(
                proyectoId: $proyectoId,
                usuarioId: $usuarioId,
                tipo: TipoCambioGastoComun::Configuracion->value,
                resumen: 'Actualizó la configuración general y las alícuotas por tipo de unidad.',
                datos: [
                    'antes' => $this->comparador->snapshotConfiguracion($antes),
                    'despues' => $this->comparador->snapshotConfiguracion($despues),
                    'cambios' => array_map(
                        static fn (CambioCampoGastoComun $cambio): array => $cambio->toArray(),
                        $cambios,
                    ),
                ],
            );
        }

        return $despues;
    }
}
