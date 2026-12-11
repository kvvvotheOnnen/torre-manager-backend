<?php

namespace Tests\Unit\Reportes;

use Features\Reportes\Domain\Entities\MovimientoGastoComunUnidad;
use Features\Reportes\Domain\Entities\PagoMovimientoGastoComun;
use Features\Reportes\Domain\Entities\ReporteHistorialGastoComunUnidad;
use PHPUnit\Framework\TestCase;

class ReporteHistorialGastoComunUnidadTest extends TestCase
{
    public function test_calcula_totales_deuda_y_composicion(): void
    {
        $reporte = $this->reporte([
            $this->movimiento('2026-10', ordinario: 50000, totalAPagar: 50000, pagada: true, pagos: [
                new PagoMovimientoGastoComun('2026-10-05 10:30', 50000, 'Débito'),
            ]),
            $this->movimiento('2026-11', ordinario: 50000, multas: 2000, totalAPagar: 52000),
            $this->movimiento('2026-12', ordinario: 50000, interes: 1000, saldo: 52000, totalAPagar: 103000),
        ]);

        $this->assertSame(153000, $reporte->totalEmitido());
        $this->assertSame(50000, $reporte->totalPagado());
        $this->assertSame(103000, $reporte->deudaActual());
        $this->assertSame(1, $reporte->periodosPagados());
        $this->assertSame(2, $reporte->periodosPendientes());
        $this->assertSame(33, $reporte->porcentajeAlDia());
        $this->assertSame(2000, $reporte->totalMultas());
        $this->assertSame(1000, $reporte->totalIntereses());
        $this->assertSame(
            [['Oct 26', 50000], ['Nov 26', 52000], ['Dic 26', 51000]],
            $reporte->emitidoPorMes(),
        );
        $this->assertSame(
            [['Gasto ordinario', 150000], ['Multas', 2000], ['Intereses por mora', 1000]],
            $reporte->composicionCobros(),
        );
    }

    public function test_al_dia_si_la_ultima_boleta_esta_pagada(): void
    {
        $reporte = $this->reporte([
            $this->movimiento('2026-11', ordinario: 40000, totalAPagar: 40000),
            $this->movimiento('2026-12', ordinario: 40000, saldo: 40000, totalAPagar: 80000, pagada: true),
        ]);

        $this->assertSame(0, $reporte->deudaActual());
    }

    public function test_sin_movimientos(): void
    {
        $reporte = $this->reporte([]);

        $this->assertSame(0, $reporte->totalEmitido());
        $this->assertSame(0, $reporte->deudaActual());
        $this->assertSame(0, $reporte->porcentajeAlDia());
        $this->assertSame([], $reporte->composicionCobros());
    }

    /** @param MovimientoGastoComunUnidad[] $movimientos */
    private function reporte(array $movimientos): ReporteHistorialGastoComunUnidad
    {
        return new ReporteHistorialGastoComunUnidad('Proyecto', 'Torre A - 101', '2026-01', '2026-12', $movimientos);
    }

    /** @param PagoMovimientoGastoComun[] $pagos */
    private function movimiento(
        string $periodo,
        int $ordinario,
        int $totalAPagar,
        int $multas = 0,
        int $interes = 0,
        int $saldo = 0,
        bool $pagada = false,
        array $pagos = [],
    ): MovimientoGastoComunUnidad {
        return new MovimientoGastoComunUnidad(
            periodo: $periodo,
            cobroOrdinario: $ordinario,
            cobroExtraordinario: 0,
            cobroFondoReserva: 0,
            cobroConsumo: 0,
            montoUsoInstalaciones: 0,
            montoMultas: $multas,
            saldoAnterior: $saldo,
            interesMora: $interes,
            totalMes: $ordinario + $multas + $interes,
            totalAPagar: $totalAPagar,
            pagada: $pagada,
            pagos: $pagos,
        );
    }
}
