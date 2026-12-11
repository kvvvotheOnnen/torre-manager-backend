<?php

namespace Features\Reportes\Domain\Services;

use Features\Reportes\Domain\Entities\PeriodoPagos;

/**
 * Cuenta movimientos en el tiempo para los gráficos de los historiales.
 * El diario se divide en 12 franjas de 2 horas y el mensual en días.
 */
final class SerieTemporalMovimientos
{
    private const HORAS_POR_FRANJA = 2;

    /**
     * @param  string[]  $fechasHoras  fechas locales `AAAA-MM-DD HH:MM`
     * @return array<int, array{0: string, 1: int}> pares [etiqueta, total]
     */
    public static function contar(PeriodoPagos $periodo, array $fechasHoras): array
    {
        return $periodo->esMensual()
            ? self::porDia($periodo, $fechasHoras)
            : self::porFranja($fechasHoras);
    }

    /**
     * Ordena un conteo de mayor a menor (empate: alfabético) y lo recorta.
     *
     * @param  array<string, int>  $conteo
     * @return array<int, array{0: string, 1: int}>
     */
    public static function ranking(array $conteo, ?int $limite = null): array
    {
        $pares = [];
        foreach ($conteo as $etiqueta => $total) {
            $pares[] = [(string) $etiqueta, $total];
        }

        usort($pares, static fn (array $a, array $b): int => [$b[1], $a[0]] <=> [$a[1], $b[0]]);

        return $limite === null ? $pares : array_slice($pares, 0, $limite);
    }

    /** @param  string[]  $fechasHoras */
    private static function porFranja(array $fechasHoras): array
    {
        $totales = array_fill(0, intdiv(24, self::HORAS_POR_FRANJA), 0);
        foreach ($fechasHoras as $fechaHora) {
            $hora = (int) substr($fechaHora, 11, 2);
            $totales[intdiv($hora, self::HORAS_POR_FRANJA)]++;
        }

        $serie = [];
        foreach ($totales as $indice => $total) {
            $desde = $indice * self::HORAS_POR_FRANJA;
            $serie[] = [sprintf('%02d-%02d', $desde, $desde + self::HORAS_POR_FRANJA), $total];
        }

        return $serie;
    }

    /** @param  string[]  $fechasHoras */
    private static function porDia(PeriodoPagos $periodo, array $fechasHoras): array
    {
        $prefijoMes = $periodo->clave();
        $dias = (int) $periodo->ultimoDia()->format('j');
        $totales = array_fill(1, $dias, 0);

        foreach ($fechasHoras as $fechaHora) {
            if (! str_starts_with($fechaHora, $prefijoMes)) {
                continue;
            }
            $dia = (int) substr($fechaHora, 8, 2);
            if (isset($totales[$dia])) {
                $totales[$dia]++;
            }
        }

        $serie = [];
        foreach ($totales as $dia => $total) {
            $serie[] = [(string) $dia, $total];
        }

        return $serie;
    }
}
