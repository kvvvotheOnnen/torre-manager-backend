<?php

namespace Features\Reportes\Data\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Features\Reportes\Domain\Contracts\GeneradorPdfPagosGastoComunInterface;
use Features\Reportes\Domain\Entities\FilaPagoGastoComun;
use Features\Reportes\Domain\Entities\ReportePagosGastoComun;

final class ReportePagosGastoComunPdfDompdf implements GeneradorPdfPagosGastoComunInterface
{
    use EstilosPdfReporte;

    public function generar(ReportePagosGastoComun $reporte): string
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

    private function html(ReportePagosGastoComun $reporte): string
    {
        $periodo = $reporte->periodo();
        $ahora = now((string) config('reportes.zona', 'America/Santiago'));
        $cantidad = count($reporte->filas());

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            .$this->css()
            .'.monto { text-align: right; white-space: nowrap; }'
            .'.totales td { background: #e2e8f0; font-weight: bold; }'
            .'</style></head><body>'
            .'<h1>Pagos de gastos comunes</h1>'
            .'<p class="subtitulo">'.e($reporte->proyectoNombre()).' · '
            .($periodo->esMensual()
                ? 'Período '.e($periodo->etiqueta()).' (del '.e($periodo->rangoLegible()).')'
                : 'Pagos del '.e($periodo->rangoLegible()))
            .'</p>'
            .'<p class="meta">'
            .($periodo->esMensual() ? 'Corte el día '.$periodo->diaCorte().' de cada mes · ' : 'Reporte diario · ')
            .$cantidad.' '.($cantidad === 1 ? 'pago' : 'pagos')
            .' · Generado por Torre Manager el '.e($ahora->format('d/m/Y H:i')).'</p>'
            .$this->tablaPagos($reporte)
            .'</body></html>';
    }

    private function tablaPagos(ReportePagosGastoComun $reporte): string
    {
        if ($reporte->filas() === []) {
            return '<p class="vacio">Sin pagos en el período.</p>';
        }

        $html = '<table class="tabla-fija"><colgroup>'
            .'<col style="width:6%"><col style="width:28%"><col style="width:15%">'
            .'<col style="width:17%"><col style="width:16%"><col style="width:18%">'
            .'</colgroup><thead><tr>'
            .'<th>#</th><th>Unidad</th><th class="monto">Multa</th>'
            .'<th class="monto">Gasto común</th><th class="monto">Pago total</th><th>Fecha y hora</th>'
            .'</tr></thead><tbody>';

        foreach ($reporte->filas() as $indice => $fila) {
            $html .= $this->filaHtml($indice + 1, $fila);
        }

        return $html.'<tr class="totales"><td></td><td>Total</td>'
            .'<td class="monto">'.e(self::clp($reporte->totalMultas())).'</td>'
            .'<td class="monto">'.e(self::clp($reporte->totalGastoComun())).'</td>'
            .'<td class="monto">'.e(self::clp($reporte->totalPagado())).'</td>'
            .'<td></td></tr></tbody></table>';
    }

    private function filaHtml(int $numero, FilaPagoGastoComun $fila): string
    {
        return '<tr><td>'.$numero.'</td>'
            .'<td>'.e($fila->unidad()).'</td>'
            .'<td class="monto">'.e(self::clp($fila->multa())).'</td>'
            .'<td class="monto">'.e(self::clp($fila->gastoComun())).'</td>'
            .'<td class="monto">'.e(self::clp($fila->total())).'</td>'
            .'<td>'.e($fila->pagadoEn()).'</td></tr>';
    }
}
