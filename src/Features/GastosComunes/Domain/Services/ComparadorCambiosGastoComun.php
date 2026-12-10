<?php

namespace Features\GastosComunes\Domain\Services;

use Features\GastosComunes\Domain\Entities\CambioCampoGastoComun;
use Features\GastosComunes\Domain\Entities\ConfiguracionGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\TarifaClasificacionGastoComun;

final class ComparadorCambiosGastoComun
{
    /** @return CambioCampoGastoComun[] */
    public function compararConfiguracion(
        ConfiguracionGastoComun $antes,
        ConfiguracionGastoComun $despues,
    ): array {
        $cambios = [];
        $configurada = $antes->configurada();

        $this->agregar(
            $cambios,
            'dia_generacion',
            'Día de generación',
            $configurada ? $antes->diaGeneracion() : null,
            $despues->diaGeneracion(),
            'entero',
        );

        $this->agregar(
            $cambios,
            'dia_corte',
            'Día de corte del período',
            $configurada ? $antes->diaCorte() : null,
            $despues->diaCorte(),
            'entero',
        );

        $this->agregar(
            $cambios,
            'tasa_fondo_reserva',
            'Fondo de reserva',
            $configurada ? $antes->tasaFondoReserva() * 100 : null,
            $despues->tasaFondoReserva() * 100,
            'porcentaje',
        );

        $this->agregar(
            $cambios,
            'tasa_interes_mora',
            'Interés por mora',
            $configurada ? $antes->tasaInteresMora() * 100 : null,
            $despues->tasaInteresMora() * 100,
            'porcentaje',
        );

        $this->agregar(
            $cambios,
            'tarifa_m3_agua_caliente',
            'Tarifa m³ agua caliente',
            $configurada ? $antes->tarifaM3AguaCaliente() : null,
            $despues->tarifaM3AguaCaliente(),
            'monto_decimal',
        );

        $tarifasAntes = $this->mapaTarifas($antes);

        foreach ($despues->tarifas() as $tarifa) {
            $clave = $tarifa->clasificacionId() ?? 'estandar';
            $anterior = $configurada
                ? (isset($tarifasAntes[$clave]) ? $tarifasAntes[$clave]->alicuota() : 0.0) * 100
                : null;

            $this->agregar(
                $cambios,
                'alicuota:'.$clave,
                'Alícuota '.$tarifa->nombre(),
                $anterior,
                $tarifa->alicuota() * 100,
                'porcentaje',
            );
        }

        return $cambios;
    }

    /** @return CambioCampoGastoComun[] */
    public function compararPeriodo(
        PeriodoGastoComun $antes,
        PeriodoGastoComun $despues,
    ): array {
        $cambios = [];
        $existe = $antes->existe();

        $this->agregar(
            $cambios,
            'total_gastos_ordinarios',
            'Gastos ordinarios',
            $existe ? $antes->totalGastosOrdinarios() : null,
            $despues->totalGastosOrdinarios(),
            'monto',
        );

        $this->agregar(
            $cambios,
            'total_gastos_extraordinarios',
            'Gastos extraordinarios',
            $existe ? $antes->totalGastosExtraordinarios() : null,
            $despues->totalGastosExtraordinarios(),
            'monto',
        );

        return $cambios;
    }

    /** @return array<string, mixed> */
    public function snapshotConfiguracion(ConfiguracionGastoComun $configuracion): array
    {
        return [
            'configurada' => $configuracion->configurada(),
            'dia_generacion' => $configuracion->diaGeneracion(),
            'dia_corte' => $configuracion->diaCorte(),
            'tasa_fondo_reserva' => $configuracion->tasaFondoReserva(),
            'tasa_interes_mora' => $configuracion->tasaInteresMora(),
            'tarifa_m3_agua_caliente' => $configuracion->tarifaM3AguaCaliente(),
            'tarifas' => array_map(
                static fn (TarifaClasificacionGastoComun $tarifa): array => [
                    'clasificacion_id' => $tarifa->clasificacionId(),
                    'nombre' => $tarifa->nombre(),
                    'alicuota' => $tarifa->alicuota(),
                ],
                $configuracion->tarifas(),
            ),
        ];
    }

    /** @return array<string, mixed> */
    public function snapshotPeriodo(PeriodoGastoComun $periodo): array
    {
        return [
            'existe' => $periodo->existe(),
            'periodo' => $periodo->periodo(),
            'periodo_nombre' => $periodo->periodoNombre(),
            'total_gastos_ordinarios' => $periodo->totalGastosOrdinarios(),
            'total_gastos_extraordinarios' => $periodo->totalGastosExtraordinarios(),
        ];
    }

    /** @return array<string, TarifaClasificacionGastoComun> */
    private function mapaTarifas(ConfiguracionGastoComun $configuracion): array
    {
        $mapa = [];

        foreach ($configuracion->tarifas() as $tarifa) {
            $mapa[$tarifa->clasificacionId() ?? 'estandar'] = $tarifa;
        }

        return $mapa;
    }

    /** @param CambioCampoGastoComun[] $cambios */
    private function agregar(
        array &$cambios,
        string $campo,
        string $etiqueta,
        mixed $antes,
        mixed $despues,
        string $formato,
    ): void {
        if ($this->sonIguales($antes, $despues)) {
            return;
        }

        $cambios[] = new CambioCampoGastoComun(
            campo: $campo,
            etiqueta: $etiqueta,
            antes: $antes,
            despues: $despues,
            formato: $formato,
        );
    }

    private function sonIguales(mixed $antes, mixed $despues): bool
    {
        if ($antes === null && $despues === null) {
            return true;
        }

        if ($antes === null || $despues === null) {
            return false;
        }

        if (is_numeric($antes) && is_numeric($despues)) {
            return abs((float) $antes - (float) $despues) <= 0.00000001;
        }

        return $antes === $despues;
    }
}
