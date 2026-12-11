<?php

namespace Features\Reportes\Data\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialCambioUnidadInterface;
use Features\Reportes\Domain\Entities\MovimientoCambioUnidad;
use Features\Reportes\Domain\Entities\ReporteHistorialCambioUnidad;

final class HistorialCambioUnidadPdfDompdf implements GeneradorPdfHistorialCambioUnidadInterface
{
    use EstilosPdfReporte;

    public function generar(ReporteHistorialCambioUnidad $reporte): string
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

    private function html(ReporteHistorialCambioUnidad $reporte): string
    {
        $periodo = $reporte->periodo();
        $ahora = now((string) config('reportes.zona', 'America/Santiago'));
        $cantidad = count($reporte->movimientos());
        $mensual = $periodo->esMensual();

        $filas = array_map(static function (MovimientoCambioUnidad $movimiento) use ($mensual): array {
            $momento = $mensual
                ? substr($movimiento->fechaHora(), 8, 2).'/'.substr($movimiento->fechaHora(), 5, 2).' '.substr($movimiento->fechaHora(), 11, 5)
                : substr($movimiento->fechaHora(), 11, 5);

            return [
                $momento,
                $movimiento->etiqueta(),
                $movimiento->residentes(),
                $movimiento->unidad(),
                $movimiento->destino() ?? '—',
                $movimiento->realizadoPor() ?? '—',
                $movimiento->detalle() ?? '—',
            ];
        }, $reporte->movimientos());

        $liberaciones = $reporte->cantidad(MovimientoCambioUnidad::LIBERACION);
        $liberados = $reporte->ocupantesLiberados();

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            .$this->css()
            .'</style></head><body>'
            .'<h1>Historial de cambios de unidad</h1>'
            .'<p class="subtitulo">'.e($reporte->proyectoNombre()).' · '
            .($mensual
                ? 'Mes de '.e($periodo->etiqueta()).' (del '.e($periodo->inicio()->format('d/m/Y')).' al '.e($periodo->ultimoDia()->format('d/m/Y')).')'
                : 'Movimientos del '.e($periodo->rangoLegible()))
            .'</p>'
            .'<p class="meta">'
            .($mensual ? 'Reporte mensual · ' : 'Reporte diario · ')
            .'Cambios, liberaciones y anexos de residentes · '
            .$cantidad.' '.($cantidad === 1 ? 'movimiento' : 'movimientos')
            .' · Generado por Torre Manager el '.e($ahora->format('d/m/Y H:i')).'</p>'
            .($reporte->parcial()
                ? '<div class="aviso-parcial">Vista previa parcial · día en curso, datos hasta '
                    .e($reporte->datosHasta() ?? $ahora->format('d/m/Y H:i')).'. No se guarda como reporte oficial.</div>'
                : '')
            .'<h2>Resumen</h2>'
            .$this->tarjetasMetricas([
                ['Cambios de unidad', (string) $reporte->cantidad(MovimientoCambioUnidad::CAMBIO), 'Residentes movidos'],
                ['Liberaciones', (string) $liberaciones, $liberados.' '.($liberados === 1 ? 'ocupante liberado' : 'ocupantes liberados')],
                ['Anexos', (string) $reporte->cantidad(MovimientoCambioUnidad::ANEXO), 'Residentes anexados'],
                ['Reasignaciones', (string) $reporte->reasignaciones(), 'Reservas y paquetes'],
            ])
            .'<h2>Gráficos</h2>'
            .$this->barraComparativa(
                'Entradas vs. salidas de ocupantes',
                $reporte->entradas(),
                'Entradas',
                $reporte->salidas(),
                'Salidas',
            )
            .$this->graficoBarras('Movimientos por tipo', $reporte->cambiosPorTipo())
            .$this->graficoColumnas(
                $mensual ? 'Movimientos por día' : 'Movimientos por franja horaria',
                $reporte->actividadEnElTiempo(),
            )
            .$this->graficoBarras('Agrupaciones con más cambios', $reporte->agrupacionesConMasCambios())
            .$this->tabla(
                'Movimientos',
                [$mensual ? 'Fecha' : 'Hora', 'Tipo', 'Residente(s)', 'Unidad', 'Destino', 'Realizado por', 'Detalle'],
                $filas,
                true,
                ['11%', '12%', '18%', '14%', '14%', '14%', '17%'],
            )
            .'<p class="meta">Entradas: llegadas a una unidad por cambio o anexo. Salidas: salidas de una unidad por cambio o liberación.</p>'
            .'</body></html>';
    }
}
