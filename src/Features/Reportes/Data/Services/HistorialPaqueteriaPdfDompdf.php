<?php

namespace Features\Reportes\Data\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialPaqueteriaInterface;
use Features\Reportes\Domain\Entities\MovimientoPaquete;
use Features\Reportes\Domain\Entities\ReporteHistorialPaqueteria;

final class HistorialPaqueteriaPdfDompdf implements GeneradorPdfHistorialPaqueteriaInterface
{
    use EstilosPdfReporte;

    public function generar(ReporteHistorialPaqueteria $reporte): string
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

    private function html(ReporteHistorialPaqueteria $reporte): string
    {
        $periodo = $reporte->periodo();
        $ahora = now((string) config('reportes.zona', 'America/Santiago'));
        $cantidad = count($reporte->movimientos());
        $formato = $periodo->esMensual() ? 'd/m H:i' : 'H:i';

        $filas = array_map(static fn (MovimientoPaquete $movimiento): array => [
            date($formato, (int) strtotime($movimiento->fechaHora())),
            $movimiento->esIngreso() ? 'Ingreso' : 'Retiro',
            $movimiento->unidad(),
            $movimiento->descripcion().($movimiento->remitente() ? ' ('.$movimiento->remitente().')' : ''),
            $movimiento->residente() ?? '—',
            $movimiento->responsable() ?? '—',
        ], $reporte->movimientos());

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            .$this->css()
            .'</style></head><body>'
            .'<h1>Historial de paquetería</h1>'
            .'<p class="subtitulo">'.e($reporte->proyectoNombre()).' · '
            .($periodo->esMensual()
                ? 'Mes de '.e($periodo->etiqueta()).' (del '.e($periodo->inicio()->format('d/m/Y')).' al '.e($periodo->ultimoDia()->format('d/m/Y')).')'
                : 'Movimientos del '.e($periodo->rangoLegible()))
            .'</p>'
            .'<p class="meta">'
            .($periodo->esMensual() ? 'Reporte mensual · ' : 'Reporte diario · ')
            .$cantidad.' '.($cantidad === 1 ? 'movimiento' : 'movimientos')
            .' · Generado por Torre Manager el '.e($ahora->format('d/m/Y H:i')).'</p>'
            .($reporte->parcial()
                ? '<div class="aviso-parcial">Vista previa parcial · día en curso, datos hasta '
                    .e($reporte->datosHasta() ?? $ahora->format('d/m/Y H:i')).'. No se guarda como reporte oficial.</div>'
                : '')
            .'<h2>Resumen</h2>'
            .$this->tarjetasMetricas([
                ['Ingresos', (string) $reporte->ingresos(), 'Paquetes recibidos'],
                ['Retiros', (string) $reporte->retiros(), 'Paquetes entregados'],
                ['Pendientes', (string) $reporte->pendientesAlCierre(), $reporte->parcial() ? 'Sin retirar ahora' : 'Sin retirar al cierre'],
            ])
            .'<h2>Gráficos</h2>'
            .$this->barraComparativa('Ingresos vs. retiros', $reporte->ingresos(), 'Ingresos', $reporte->retiros(), 'Retiros')
            .$this->graficoColumnas(
                $periodo->esMensual() ? 'Movimientos por día' : 'Movimientos por franja horaria',
                $reporte->actividadEnElTiempo(),
            )
            .$this->graficoBarras('Unidades con más paquetes recibidos', $reporte->unidadesConMasIngresos())
            .$this->tabla(
                'Movimientos',
                [$periodo->esMensual() ? 'Fecha' : 'Hora', 'Tipo', 'Unidad', 'Paquete', 'Residente', 'Registró / Retiró'],
                $filas,
                true,
                ['11%', '9%', '11%', '31%', '19%', '19%'],
            )
            .'</body></html>';
    }
}
