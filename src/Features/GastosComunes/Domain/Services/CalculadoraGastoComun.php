<?php

namespace Features\GastosComunes\Domain\Services;

use Features\GastosComunes\Domain\Entities\CalculoGastoComun;

final class CalculadoraGastoComun
{
    public function calcular(
        int $totalGastosOrdinarios,
        int $totalGastosExtraordinarios,
        float $tasaFondoReserva,
        float $alicuota,
    ): CalculoGastoComun {
        $cobroOrdinario = (int) round($totalGastosOrdinarios * $alicuota);
        $cobroExtraordinario = (int) round($totalGastosExtraordinarios * $alicuota);
        $cobroFondoReserva = (int) round($cobroOrdinario * $tasaFondoReserva);
        $totalMes = $cobroOrdinario + $cobroExtraordinario + $cobroFondoReserva;

        return new CalculoGastoComun(
            cobroOrdinario: $cobroOrdinario,
            cobroExtraordinario: $cobroExtraordinario,
            cobroFondoReserva: $cobroFondoReserva,
            totalMes: $totalMes,
            totalAPagar: $totalMes,
        );
    }
}
