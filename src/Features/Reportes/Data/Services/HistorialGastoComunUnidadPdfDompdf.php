<?php

namespace Features\Reportes\Data\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialGastoComunUnidadInterface;
use Features\Reportes\Domain\Entities\MovimientoGastoComunUnidad;
use Features\Reportes\Domain\Entities\PagoMovimientoGastoComun;
use Features\Reportes\Domain\Entities\ReporteHistorialGastoComunUnidad;

final class HistorialGastoComunUnidadPdfDompdf implements GeneradorPdfHistorialGastoComunUnidadInterface
{
    use EstilosPdfReporte;

    private const MESES = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
        7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];

    public function generar(ReporteHistorialGastoComunUnidad $reporte): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html($reporte), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function html(ReporteHistorialGastoComunUnidad $reporte): string
    {
        $ahora = now((string) config('reportes.zona', 'America/Santiago'));
        $movimientos = $reporte->movimientos();
        $cantidad = count($movimientos);
        $pagados = $reporte->periodosPagados();
        $pendientes = $reporte->periodosPendientes();

        $filas = array_map(static function (MovimientoGastoComunUnidad $movimiento): array {
            $pagos = $movimiento->pagos();

            return [
                self::mesLargo($movimiento->periodo()),
                self::clp($movimiento->totalMes()),
                $movimiento->saldoAnterior() > 0 ? self::clp($movimiento->saldoAnterior()) : '—',
                self::clp($movimiento->totalAPagar()),
                $movimiento->pagada() ? 'Pagada' : 'Pendiente',
                $pagos === []
                    ? '—'
                    : implode(' · ', array_map(
                        static fn (PagoMovimientoGastoComun $pago): string => self::fecha($pago->fechaHora())
                            .' '.self::clp($pago->monto()).' ('.$pago->medio().')',
                        $pagos,
                    )),
            ];
        }, $movimientos);

        $emitidoPorMes = array_map(
            static fn (MovimientoGastoComunUnidad $m): array => [$m->etiquetaCorta(), $m->totalMes(), ! $m->pagada()],
            $movimientos,
        );

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            .$this->css()
            .'</style></head><body>'
            .'<h1>Historial de gasto común por unidad</h1>'
            .'<p class="subtitulo">'.e($reporte->proyectoNombre()).' · Unidad '.e($reporte->unidad()).' · '
            .'De '.e(self::mesLargo($reporte->desde())).' a '.e(self::mesLargo($reporte->hasta())).'</p>'
            .'<p class="meta">Vista previa · '
            .$cantidad.' '.($cantidad === 1 ? 'periodo emitido' : 'periodos emitidos')
            .' · Generado por Torre Manager el '.e($ahora->format('d/m/Y H:i')).'</p>'
            .'<div class="aviso-parcial">Documento generado en el momento. No se guarda como reporte oficial.</div>'
            .'<h2>Resumen</h2>'
            .$this->tarjetasMetricas([
                ['Emitido', self::clp($reporte->totalEmitido()), 'Cargos de cada mes'],
                ['Pagado', self::clp($reporte->totalPagado()), 'Pagos aprobados'],
                ['Deuda actual', self::clp($reporte->deudaActual()), $reporte->deudaActual() > 0 ? 'Última boleta pendiente' : 'Al día'],
                ['Periodos al día', $reporte->porcentajeAlDia().'%', $pagados.' de '.$cantidad],
                ['Multas e intereses', self::clp($reporte->totalMultas() + $reporte->totalIntereses()), 'Multas '.self::clp($reporte->totalMultas())],
            ])
            .'<h2>Gráficos</h2>'
            .$this->graficoColumnas(
                'Monto emitido por mes',
                $emitidoPorMes,
                static fn (int $valor): string => self::compacto($valor),
                '<span class="punto punto-azul"></span>Pagada &nbsp; <span class="punto punto-b"></span>Pendiente',
            )
            .$this->barraComparativa('Periodos pagados vs. pendientes', $pagados, 'Pagados', $pendientes, 'Pendientes')
            .$this->graficoBarras(
                'Composición de lo cobrado',
                $reporte->composicionCobros(),
                static fn (int $valor): string => self::clp($valor),
            )
            .$this->tabla(
                'Detalle por periodo',
                ['Periodo', 'Cargos del mes', 'Saldo anterior', 'Total a pagar', 'Estado', 'Pagos (fecha, monto, medio)'],
                $filas,
                true,
                ['14%', '13%', '13%', '13%', '10%', '37%'],
            )
            .'<p class="meta">Los cargos del mes no incluyen el saldo anterior. Una boleta impaga se arrastra a la '
            .'siguiente como saldo anterior, por eso la deuda actual es el total de la última boleta pendiente.</p>'
            .'</body></html>';
    }

    private static function mesLargo(string $periodo): string
    {
        $mes = (int) substr($periodo, 5, 2);

        return ucfirst(self::MESES[$mes] ?? $periodo).' '.substr($periodo, 0, 4);
    }

    private static function fecha(string $fechaHora): string
    {
        return $fechaHora === '' ? 's/f' : substr($fechaHora, 8, 2).'/'.substr($fechaHora, 5, 2).'/'.substr($fechaHora, 0, 4);
    }

    private static function compacto(int $valor): string
    {
        if ($valor >= 1_000_000) {
            return '$'.str_replace('.', ',', (string) round($valor / 1_000_000, 1)).'M';
        }

        if ($valor >= 1_000) {
            return '$'.round($valor / 1_000).'k';
        }

        return '$'.$valor;
    }
}
