<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\ConfiguracionGastoComun;
use Features\GastosComunes\Domain\Entities\TipoCambioGastoComun;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;

final class GuardarConfiguracionGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function execute(string $proyectoId, string $usuarioId, array $datos): ConfiguracionGastoComun
    {
        $configuracion = $this->repository->guardarConfiguracion($proyectoId, $usuarioId, $datos);

        $this->repository->registrarCambio(
            proyectoId: $proyectoId,
            usuarioId: $usuarioId,
            tipo: TipoCambioGastoComun::Configuracion->value,
            resumen: 'Actualizó la configuración general y las alícuotas por tipo de unidad.',
            datos: [
                'dia_generacion' => $configuracion->diaGeneracion(),
                'tasa_fondo_reserva' => $configuracion->tasaFondoReserva(),
                'tasa_interes_mora' => $configuracion->tasaInteresMora(),
                'tarifa_m3_agua_caliente' => $configuracion->tarifaM3AguaCaliente(),
                'tarifas' => array_map(
                    static fn ($tarifa) => [
                        'clasificacion_id' => $tarifa->clasificacionId(),
                        'nombre' => $tarifa->nombre(),
                        'alicuota' => $tarifa->alicuota(),
                    ],
                    $configuracion->tarifas(),
                ),
            ],
        );

        return $configuracion;
    }
}
