<?php

namespace Tests\Unit;

use Features\GastosComunes\Domain\Services\CalculadoraGastoComun;
use PHPUnit\Framework\TestCase;

class CalculadoraGastoComunTest extends TestCase
{
    public function test_calcula_prorrateo_y_fondo_de_reserva(): void
    {
        $calculo = (new CalculadoraGastoComun)->calcular(
            totalGastosOrdinarios: 100000,
            totalGastosExtraordinarios: 20000,
            tasaFondoReserva: 0.05,
            alicuota: 0.4,
        );

        $this->assertSame(40000, $calculo->cobroOrdinario());
        $this->assertSame(8000, $calculo->cobroExtraordinario());
        $this->assertSame(2000, $calculo->cobroFondoReserva());
        $this->assertSame(50000, $calculo->totalMes());
        $this->assertSame(50000, $calculo->totalAPagar());
    }
}
