<?php

namespace Features\Reportes\Data\Services;

use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use Features\Reportes\Domain\Contracts\GeneradorPdfReporteInterface;
use Features\Reportes\Domain\Entities\ContenidoReporteDiario;

final class ReportePdfDompdf implements GeneradorPdfReporteInterface
{
    public function generar(ContenidoReporteDiario $contenido, bool $parcial = false): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html($contenido, $parcial), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function html(ContenidoReporteDiario $contenido, bool $parcial = false): string
    {
        $resumen = $contenido->resumen();
        $ahora = now('America/Santiago');
        $titulo = $parcial
            ? 'Reporte parcial del día (en curso)'
            : 'Reporte diario de operaciones';
        $meta = $parcial
            ? 'Corte a las '.e($ahora->format('H:i')).' · Generado por Torre Manager el '.e($ahora->format('d/m/Y H:i'))
            : 'Generado por Torre Manager · '.e($ahora->format('d/m/Y H:i'));

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            .$this->css()
            .'</style></head><body>'
            .'<h1>'.e($titulo).'</h1>'
            .'<p class="subtitulo">'.e($contenido->proyectoNombre()).' · '.e($this->fechaLarga($contenido->fecha())).'</p>'
            .'<p class="meta">'.$meta.'</p>'
            .$this->resumenNarrativo($resumen)
            .$this->tablaResumen($resumen)
            .$this->tabla(
                'Multas aplicadas',
                ['Unidad', 'Motivo', 'Monto', 'Aplicada por', 'Estado', 'Hora'],
                array_map(static fn (array $item): array => [
                    $item['unidad'],
                    $item['motivo'],
                    self::clp((int) $item['monto']),
                    $item['administrador'] ?? '-',
                    $item['estado'],
                    $item['creado_en'] ?? '-',
                ], $contenido->multas()),
            )
            .$this->tabla(
                'Gastos comunes pagados',
                ['Unidad', 'Período', 'Monto', '¿Incluyó multa?', 'Hora'],
                array_map(static fn (array $item): array => [
                    $item['unidad'],
                    $item['periodo'],
                    self::clp((int) $item['monto']),
                    $item['incluye_multas'] ? 'Sí' : 'No',
                    $item['pagado_en'] ?? '-',
                ], $contenido->gastos()),
            )
            .$this->tabla(
                'Solicitudes creadas',
                ['Unidad', 'Tipo', 'Estado', 'Solicitante', 'Hora'],
                array_map(static fn (array $item): array => [
                    $item['unidad'],
                    $item['tipo'],
                    $item['estado'],
                    $item['solicitante'] ?? '-',
                    $item['creado_en'] ?? '-',
                ], $contenido->solicitudesCreadas()),
            )
            .$this->tabla(
                'Solicitudes decididas',
                ['Unidad', 'Estado', 'Solicitante', 'Decidida por', 'Motivo del rechazo', 'Hora'],
                array_map(static fn (array $item): array => [
                    $item['unidad'],
                    $item['estado'],
                    $item['solicitante'] ?? '-',
                    $item['decidido_por'] ?? '-',
                    $item['motivo_rechazo'] ?? '-',
                    $item['decidido_en'] ?? '-',
                ], $contenido->solicitudesDecididas()),
            )
            .$this->tabla(
                'Cambios de unidad',
                ['Tipo', 'Resumen', 'Detalle', 'Gestionado por', 'Hora'],
                array_map(static fn (array $item): array => [
                    $item['tipo'],
                    $item['resumen'],
                    $item['detalle'] ?? 'Sin detalle disponible.',
                    $item['usuario'] ?? '-',
                    $item['creado_en'] ?? '-',
                ], $contenido->cambiosUnidad()),
                true,
                ['12%', '24%', '40%', '14%', '10%'],
            )
            .$this->tabla(
                'Paquetes recibidos',
                ['Descripción', 'Remitente', 'Unidad', 'Residente', 'Recibido'],
                array_map(static fn (array $item): array => [
                    $item['descripcion'],
                    $item['remitente'] ?? '-',
                    $item['unidad'],
                    $item['residente'] ?? '-',
                    $item['recibido_en'] ?? '-',
                ], $contenido->paquetesRecibidos()),
            )
            .$this->tabla(
                'Paquetes retirados',
                ['Descripción', 'Unidad', 'Residente', 'Retirado por', 'Retirado'],
                array_map(static fn (array $item): array => [
                    $item['descripcion'],
                    $item['unidad'],
                    $item['residente'] ?? '-',
                    $item['retirado_por'] ?? '-',
                    $item['retirado_en'] ?? '-',
                ], $contenido->paquetesRetirados()),
            )
            .$this->tabla(
                'Votaciones iniciadas',
                ['Votación', 'Inicio', 'Fin', 'Creada por'],
                array_map(static fn (array $item): array => [
                    $item['titulo'],
                    $item['fecha_inicio'] ?? '-',
                    $item['fecha_fin'] ?? '-',
                    $item['creado_por'] ?? '-',
                ], $contenido->votacionesIniciadas()),
            )
            .$this->tabla(
                'Participación en votaciones',
                ['Votación', 'Votante', 'Unidades', 'Hora'],
                array_map(static fn (array $item): array => [
                    $item['votacion'],
                    $item['usuario'] ?? '-',
                    $item['unidades'] === [] ? 'Sin unidad' : implode(', ', $item['unidades']),
                    $item['votado_en'] ?? '-',
                ], $contenido->votos()),
            )
            .'</body></html>';
    }

    /** @param array<string, mixed> $resumen */
    private function tablaResumen(array $resumen): string
    {
        $items = [
            'Multas aplicadas' => $resumen['multas'] ?? 0,
            'Monto multas' => self::clp((int) ($resumen['monto_multas'] ?? 0)),
            'Pagos de gasto común' => $resumen['pagos_gastos_comunes'] ?? 0,
            'Monto pagado gasto común' => self::clp((int) ($resumen['monto_pagos_gastos_comunes'] ?? 0)),
            'Solicitudes creadas' => $resumen['solicitudes_creadas'] ?? 0,
            'Solicitudes decididas' => $resumen['solicitudes_decididas'] ?? 0,
            'Cambios de unidad' => $resumen['cambios_unidad'] ?? 0,
            'Paquetes recibidos' => $resumen['paquetes_recibidos'] ?? 0,
            'Paquetes retirados' => $resumen['paquetes_retirados'] ?? 0,
            'Votaciones iniciadas' => $resumen['votaciones_iniciadas'] ?? 0,
            'Votos emitidos' => $resumen['votos'] ?? 0,
        ];

        $filas = '';
        foreach ($items as $etiqueta => $valor) {
            $filas .= '<tr><td>'.e($etiqueta).'</td><td class="numero">'.e((string) $valor).'</td></tr>';
        }

        return '<h2>Resumen ejecutivo</h2><table class="resumen">'.$filas.'</table>';
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $filas
     */
    private function tabla(
        string $titulo,
        array $headers,
        array $filas,
        bool $fija = false,
        array $anchos = [],
    ): string {
        $clase = $fija ? ' class="tabla-fija"' : '';
        $html = '<h2>'.e($titulo).'</h2>';

        if ($filas === []) {
            return $html.'<p class="vacio">Sin movimientos registrados.</p>';
        }

        $html .= '<table'.$clase.'>';

        if ($anchos !== []) {
            $html .= '<colgroup>';
            foreach ($anchos as $ancho) {
                $html .= '<col style="width:'.e((string) $ancho).'">';
            }
            $html .= '</colgroup>';
        }

        $html .= '<thead><tr>';
        foreach ($headers as $header) {
            $html .= '<th>'.e($header).'</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($filas as $fila) {
            $html .= '<tr>';
            foreach ($fila as $valor) {
                $html .= '<td>'.e((string) $valor).'</td>';
            }
            $html .= '</tr>';
        }

        return $html.'</tbody></table>';
    }

    /** @param array<string, mixed> $resumen */
    private function resumenNarrativo(array $resumen): string
    {
        $multas = (int) ($resumen['multas'] ?? 0);
        $pagos = (int) ($resumen['pagos_gastos_comunes'] ?? 0);
        $solicitudes = (int) ($resumen['solicitudes_creadas'] ?? 0);
        $decididas = (int) ($resumen['solicitudes_decididas'] ?? 0);
        $cambios = (int) ($resumen['cambios_unidad'] ?? 0);
        $recibidos = (int) ($resumen['paquetes_recibidos'] ?? 0);
        $retirados = (int) ($resumen['paquetes_retirados'] ?? 0);
        $votaciones = (int) ($resumen['votaciones_iniciadas'] ?? 0);
        $votos = (int) ($resumen['votos'] ?? 0);

        $partes = [
            $multas === 0
                ? 'No se aplicaron multas.'
                : ($multas === 1
                    ? 'Se aplicó 1 multa por '.self::clp((int) ($resumen['monto_multas'] ?? 0)).'.'
                    : 'Se aplicaron '.$multas.' multas por '.self::clp((int) ($resumen['monto_multas'] ?? 0)).'.'),
            $pagos === 0
                ? 'No se registraron pagos de gasto común.'
                : ($pagos === 1
                    ? 'Se pagó 1 gasto común por '.self::clp((int) ($resumen['monto_pagos_gastos_comunes'] ?? 0)).'.'
                    : 'Se pagaron '.$pagos.' gastos comunes por '.self::clp((int) ($resumen['monto_pagos_gastos_comunes'] ?? 0)).'.'),
            'Se recibieron '.$solicitudes.' solicitudes y se decidieron '.$decididas.'.',
            'Se registraron '.$cambios.' cambios de unidad.',
            'Llegaron '.$recibidos.' paquetes y se retiraron '.$retirados.'.',
            'Se iniciaron '.$votaciones.' votaciones y votaron '.$votos.' personas.',
        ];

        return '<div class="resumen-texto">'.e(implode(' ', $partes)).'</div>';
    }

    private function fechaLarga(string $fecha): string
    {
        try {
            return CarbonImmutable::parse($fecha)
                ->locale('es')
                ->translatedFormat('l j \d\e F \d\e Y');
        } catch (\Throwable) {
            return $fecha;
        }
    }

    private function css(): string
    {
        return <<<'CSS'
            @page { margin: 26px; }
            body { font-family: "DejaVu Sans", sans-serif; color: #1f2937; font-size: 8.5px; }
            h1 { font-size: 17px; margin: 0 0 2px; color: #0f172a; }
            h2 { font-size: 11px; margin: 16px 0 5px; color: #0f172a; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
            .subtitulo { font-size: 10px; margin: 0 0 2px; color: #334155; }
            .meta { font-size: 8px; margin: 0 0 8px; color: #64748b; }
            .vacio { color: #64748b; margin: 2px 0 8px; }
            .resumen-texto { color: #334155; font-size: 9px; line-height: 1.45; margin: 4px 0 10px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
            .tabla-fija { table-layout: fixed; }
            th { background: #e2e8f0; color: #0f172a; text-align: left; padding: 4px; border: 0.5px solid #cbd5e1; font-size: 8px; }
            td, th { word-wrap: break-word; overflow-wrap: break-word; }
            td { padding: 3px 4px; border: 0.5px solid #e2e8f0; vertical-align: top; }
            tr:nth-child(even) td { background: #f8fafc; }
            .resumen { width: 55%; }
            .resumen td { padding: 3px 6px; }
            .numero { text-align: right; font-weight: bold; }
            CSS;
    }

    private static function clp(int $valor): string
    {
        return '$'.number_format($valor, 0, ',', '.');
    }
}
