<?php

namespace Features\GastosComunes\Domain\UseCases;

use Features\GastosComunes\Domain\Entities\EstadoBoletaGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoPeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Events\BoletaGastoComunGenerada;
use Features\GastosComunes\Domain\Exceptions\ConfiguracionGastoComunInvalidaException;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\GastosComunes\Domain\Services\CalculadoraGastoComun;

final class GenerarBoletasGastoComunUseCase
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
        private readonly CalculadoraGastoComun $calculadora,
    ) {}

    /**
     * @throws ConfiguracionGastoComunInvalidaException
     */
    public function execute(string $proyectoId, string $periodo, ?string $usuarioId = null): PeriodoGastoComun
    {
        $periodoActual = $this->repository->obtenerPeriodo($proyectoId, $periodo);

        if (! $periodoActual->existe()) {
            throw ConfiguracionGastoComunInvalidaException::becausePeriodoSinTotales();
        }

        if ($periodoActual->estado() === EstadoPeriodoGastoComun::Generado) {
            return $periodoActual;
        }

        $configuracion = $this->repository->obtenerConfiguracion($proyectoId);

        if (! $configuracion->configurada()) {
            throw ConfiguracionGastoComunInvalidaException::becauseSinConfiguracion();
        }

        if (! $configuracion->resumenAlicuotas()->valido()) {
            throw ConfiguracionGastoComunInvalidaException::becauseAlicuotasNoSumanCien();
        }

        $unidades = $this->repository->listarUnidadesParaGeneracion($proyectoId);

        if ($unidades === []) {
            throw ConfiguracionGastoComunInvalidaException::becauseSinUnidades();
        }

        $boletas = [];

        foreach ($unidades as $unidad) {
            $calculo = $this->calculadora->calcular(
                totalGastosOrdinarios: $periodoActual->totalGastosOrdinarios(),
                totalGastosExtraordinarios: $periodoActual->totalGastosExtraordinarios(),
                tasaFondoReserva: $configuracion->tasaFondoReserva(),
                alicuota: $unidad->alicuota(),
            );

            $boletas[] = [
                'unidad_principal_id' => $unidad->unidadPrincipalId(),
                'clasificacion_id' => $unidad->clasificacionId(),
                'clasificacion_nombre' => $unidad->clasificacionNombre(),
                'alicuota' => $unidad->alicuota(),
                'cobro_ordinario' => $calculo->cobroOrdinario(),
                'cobro_extraordinario' => $calculo->cobroExtraordinario(),
                'cobro_fondo_reserva' => $calculo->cobroFondoReserva(),
                'total_mes' => $calculo->totalMes(),
                'total_a_pagar' => $calculo->totalAPagar(),
                'estado' => EstadoBoletaGastoComun::Pendiente->value,
            ];
        }

        $generado = $this->repository->generarBoletas(
            $proyectoId,
            $periodo,
            $boletas,
            $usuarioId,
            [
                'tasa_fondo_reserva' => $configuracion->tasaFondoReserva(),
                'tasa_interes_mora' => $configuracion->tasaInteresMora(),
                'tarifa_m3_agua_caliente' => $configuracion->tarifaM3AguaCaliente(),
            ],
        );

        foreach ($unidades as $unidad) {
            event(new BoletaGastoComunGenerada(
                proyectoId: $proyectoId,
                unidadPrincipalId: $unidad->unidadPrincipalId(),
                unidadIdentificador: $unidad->identificador(),
                periodo: $periodo,
                periodoNombre: $generado->periodoNombre(),
            ));
        }

        return $generado;
    }
}
