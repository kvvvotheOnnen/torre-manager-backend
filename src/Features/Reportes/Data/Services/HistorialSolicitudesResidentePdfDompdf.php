<?php

namespace Features\Reportes\Data\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialSolicitudesResidenteInterface;
use Features\Reportes\Domain\Entities\MovimientoSolicitudResidente;
use Features\Reportes\Domain\Entities\ReporteHistorialSolicitudesResidente;

final class HistorialSolicitudesResidentePdfDompdf implements GeneradorPdfHistorialSolicitudesResidenteInterface
{
    use EstilosPdfReporte;

    public function generar(ReporteHistorialSolicitudesResidente $reporte): string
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

    private function html(ReporteHistorialSolicitudesResidente $reporte): string
    {
        $periodo = $reporte->periodo();
        $ahora = now((string) config('reportes.zona', 'America/Santiago'));
        $cantidad = count($reporte->movimientos());
        $mensual = $periodo->esMensual();

        $filas = array_map(static function (MovimientoSolicitudResidente $movimiento) use ($mensual): array {
            $momento = $mensual
                ? substr($movimiento->fechaHora(), 8, 2).'/'.substr($movimiento->fechaHora(), 5, 2).' '.substr($movimiento->fechaHora(), 11, 5)
                : substr($movimiento->fechaHora(), 11, 5);
            $solicitante = $movimiento->solicitante();
            $acompanantes = [];
            if ($movimiento->personas() > 1) {
                $acompanantes[] = '+'.($movimiento->personas() - 1).' '.($movimiento->personas() === 2 ? 'persona' : 'personas');
            }
            if ($movimiento->mascotas() > 0) {
                $acompanantes[] = $movimiento->mascotas().' '.($movimiento->mascotas() === 1 ? 'mascota' : 'mascotas');
            }
            $decision = $movimiento->esDecision()
                ? implode(' · ', array_filter([$movimiento->decididoPor(), $movimiento->detalle()]))
                : '';

            return [
                $momento,
                $movimiento->etiqueta(),
                $solicitante.($acompanantes !== [] ? ' ('.implode(', ', $acompanantes).')' : ''),
                $movimiento->unidad(),
                $movimiento->vinculoLegible(),
                $movimiento->origenLegible(),
                $decision !== '' ? $decision : '—',
            ];
        }, $reporte->movimientos());

        $personas = $reporte->personasRecibidas();

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            .$this->css()
            .'</style></head><body>'
            .'<h1>Historial de solicitudes de residente</h1>'
            .'<p class="subtitulo">'.e($reporte->proyectoNombre()).' · '
            .($mensual
                ? 'Mes de '.e($periodo->etiqueta()).' (del '.e($periodo->inicio()->format('d/m/Y')).' al '.e($periodo->ultimoDia()->format('d/m/Y')).')'
                : 'Movimientos del '.e($periodo->rangoLegible()))
            .'</p>'
            .'<p class="meta">'
            .($mensual ? 'Reporte mensual · ' : 'Reporte diario · ')
            .'Solicitudes de ingreso de nuevos residentes · '
            .$cantidad.' '.($cantidad === 1 ? 'movimiento' : 'movimientos')
            .' · Generado por Torre Manager el '.e($ahora->format('d/m/Y H:i')).'</p>'
            .($reporte->parcial()
                ? '<div class="aviso-parcial">Vista previa parcial · día en curso, datos hasta '
                    .e($reporte->datosHasta() ?? $ahora->format('d/m/Y H:i')).'. No se guarda como reporte oficial.</div>'
                : '')
            .'<h2>Resumen</h2>'
            .$this->tarjetasMetricas([
                ['Recibidas', (string) $reporte->cantidad(MovimientoSolicitudResidente::RECEPCION), $personas.' '.($personas === 1 ? 'persona' : 'personas')],
                ['Aprobadas', (string) $reporte->cantidad(MovimientoSolicitudResidente::APROBACION), 'Decisiones'],
                ['Rechazadas', (string) $reporte->cantidad(MovimientoSolicitudResidente::RECHAZO), 'Decisiones'],
                ['Pendientes', (string) $reporte->pendientesAlCierre(), $reporte->parcial() ? 'Sin decidir ahora' : 'Sin decidir al cierre'],
                ['Respuesta promedio', self::duracion($reporte->tiempoRespuestaPromedioHoras()), 'Desde la recepción'],
            ])
            .'<h2>Gráficos</h2>'
            .$this->barraComparativa(
                'Solicitudes aprobadas vs. rechazadas',
                $reporte->cantidad(MovimientoSolicitudResidente::APROBACION),
                'Aprobadas',
                $reporte->cantidad(MovimientoSolicitudResidente::RECHAZO),
                'Rechazadas',
            )
            .$this->graficoBarras('Solicitudes recibidas por tipo de vínculo', $reporte->solicitudesPorVinculo())
            .$this->graficoBarras('Solicitudes recibidas por origen', $reporte->solicitudesPorOrigen())
            .$this->graficoColumnas(
                $mensual ? 'Movimientos por día' : 'Movimientos por franja horaria',
                $reporte->actividadEnElTiempo(),
            )
            .$this->tabla(
                'Movimientos',
                [$mensual ? 'Fecha' : 'Hora', 'Tipo', 'Solicitante', 'Unidad', 'Vínculo', 'Origen', 'Decidido por / Detalle'],
                $filas,
                true,
                ['10%', '12%', '20%', '14%', '11%', '12%', '21%'],
            )
            .'<p class="meta">Una solicitud aparece el día que se recibió y otra vez el día que se aprobó o rechazó.</p>'
            .'</body></html>';
    }

    private static function duracion(?float $horas): string
    {
        if ($horas === null) {
            return '—';
        }
        if ($horas < 1) {
            return max(1, (int) round($horas * 60)).' min';
        }
        if ($horas < 48) {
            return number_format($horas, 1, ',', '.').' h';
        }

        return number_format($horas / 24, 1, ',', '.').' días';
    }
}
