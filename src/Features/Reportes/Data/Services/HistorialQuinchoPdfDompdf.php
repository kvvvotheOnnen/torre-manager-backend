<?php

namespace Features\Reportes\Data\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialQuinchoInterface;
use Features\Reportes\Domain\Entities\MovimientoReserva;
use Features\Reportes\Domain\Entities\ReporteHistorialQuincho;

final class HistorialQuinchoPdfDompdf implements GeneradorPdfHistorialQuinchoInterface
{
    use EstilosPdfReporte;

    public function generar(ReporteHistorialQuincho $reporte): string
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

    private function html(ReporteHistorialQuincho $reporte): string
    {
        $periodo = $reporte->periodo();
        $ahora = now((string) config('reportes.zona', 'America/Santiago'));
        $cantidad = count($reporte->movimientos());
        $mensual = $periodo->esMensual();

        $filas = array_map(static function (MovimientoReserva $movimiento) use ($mensual): array {
            $momento = $mensual
                ? substr($movimiento->fechaHora(), 8, 2).'/'.substr($movimiento->fechaHora(), 5, 2).' '.substr($movimiento->fechaHora(), 11, 5)
                : substr($movimiento->fechaHora(), 11, 5);
            $reservado = $movimiento->fechaReservada() !== ''
                ? substr($movimiento->fechaReservada(), 8, 2).'/'.substr($movimiento->fechaReservada(), 5, 2).'/'.substr($movimiento->fechaReservada(), 0, 4)
                : '—';
            $detalle = $movimiento->tipo() === MovimientoReserva::PAGO
                ? self::clp($movimiento->monto())
                : ($movimiento->detalle() ?? '');

            return [
                $momento,
                $movimiento->etiqueta(),
                $movimiento->espacio(),
                $reservado,
                $movimiento->unidad() ?? '—',
                $movimiento->responsable() ?? '—',
                $detalle !== '' ? $detalle : '—',
            ];
        }, $reporte->movimientos());

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            .$this->css()
            .'</style></head><body>'
            .'<h1>Historial del quincho</h1>'
            .'<p class="subtitulo">'.e($reporte->proyectoNombre()).' · '
            .($mensual
                ? 'Mes de '.e($periodo->etiqueta()).' (del '.e($periodo->inicio()->format('d/m/Y')).' al '.e($periodo->ultimoDia()->format('d/m/Y')).')'
                : 'Movimientos del '.e($periodo->rangoLegible()))
            .'</p>'
            .'<p class="meta">'
            .($mensual ? 'Reporte mensual · ' : 'Reporte diario · ')
            .'Reservas de espacios comunes · '
            .$cantidad.' '.($cantidad === 1 ? 'movimiento' : 'movimientos')
            .' · Generado por Torre Manager el '.e($ahora->format('d/m/Y H:i')).'</p>'
            .($reporte->parcial()
                ? '<div class="aviso-parcial">Vista previa parcial · día en curso, datos hasta '
                    .e($reporte->datosHasta() ?? $ahora->format('d/m/Y H:i')).'. No se guarda como reporte oficial.</div>'
                : '')
            .'<h2>Resumen</h2>'
            .$this->tarjetasMetricas([
                ['Solicitudes', (string) $reporte->cantidad(MovimientoReserva::SOLICITUD), 'Reservas pedidas'],
                ['Aprobadas', (string) $reporte->cantidad(MovimientoReserva::APROBACION), 'Decisiones'],
                ['Rechazadas', (string) $reporte->cantidad(MovimientoReserva::RECHAZO), 'Decisiones'],
                ['Pagos', self::clp($reporte->montoPagado()), $reporte->cantidad(MovimientoReserva::PAGO).' aprobados'],
                ['Bloqueos', (string) $reporte->cantidad(MovimientoReserva::BLOQUEO), $reporte->cantidad(MovimientoReserva::DESBLOQUEO).' desbloqueos'],
            ])
            .'<h2>Gráficos</h2>'
            .$this->barraComparativa(
                'Solicitudes aprobadas vs. rechazadas',
                $reporte->cantidad(MovimientoReserva::APROBACION),
                'Aprobadas',
                $reporte->cantidad(MovimientoReserva::RECHAZO),
                'Rechazadas',
            )
            .$this->graficoColumnas(
                $mensual ? 'Movimientos por día' : 'Movimientos por franja horaria',
                $reporte->actividadEnElTiempo(),
            )
            .$this->graficoBarras('Solicitudes por espacio', $reporte->solicitudesPorEspacio())
            .$this->tabla(
                'Movimientos',
                [$mensual ? 'Fecha' : 'Hora', 'Tipo', 'Espacio', 'Día reservado', 'Unidad', 'Responsable', 'Detalle'],
                $filas,
                true,
                ['11%', '11%', '13%', '12%', '10%', '20%', '23%'],
            )
            .'<p class="meta">Las cancelaciones y las expiraciones por falta de pago no se incluyen porque no registran la hora en que ocurrieron.</p>'
            .'</body></html>';
    }
}
