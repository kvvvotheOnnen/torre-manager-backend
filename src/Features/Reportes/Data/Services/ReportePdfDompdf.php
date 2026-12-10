<?php

namespace Features\Reportes\Data\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Features\Reportes\Domain\Contracts\GeneradorPdfReporteInterface;
use Features\Reportes\Domain\Entities\ContenidoReporteDiario;

final class ReportePdfDompdf implements GeneradorPdfReporteInterface
{
    public function generar(ContenidoReporteDiario $contenido): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html($contenido), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function html(ContenidoReporteDiario $contenido): string
    {
        $resumen = $contenido->resumen();

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            .$this->css()
            .'</style></head><body>'
            .'<h1>Reporte diario de operaciones</h1>'
            .'<p class="subtitulo">'.e($contenido->proyectoNombre()).' · '.e($contenido->fecha()).'</p>'
            .'<p class="meta">Generado por Torre Manager · '.e(now('America/Santiago')->format('Y-m-d H:i')).'</p>'
            .$this->tablaResumen($resumen)
            .$this->tabla(
                'Multas aplicadas',
                ['Unidad', 'Monto', 'Motivo', 'Administrador', 'Estado', 'Fecha'],
                array_map(static fn (array $item): array => [
                    $item['unidad'],
                    self::clp((int) $item['monto']),
                    $item['motivo'],
                    $item['administrador'] ?? '-',
                    $item['estado'],
                    $item['creado_en'] ?? '-',
                ], $contenido->multas()),
            )
            .$this->tabla(
                'Gastos comunes pagados',
                ['Periodo', 'Unidad', 'Monto', 'Incluye multa', 'Multa', 'Pagado'],
                array_map(static fn (array $item): array => [
                    $item['periodo'],
                    $item['unidad'],
                    self::clp((int) $item['monto']),
                    $item['incluye_multas'] ? 'Sí' : 'No',
                    self::clp((int) $item['monto_multas']),
                    $item['pagado_en'] ?? '-',
                ], $contenido->gastos()),
            )
            .$this->tabla(
                'Solicitudes creadas',
                ['Unidad', 'Tipo', 'Estado', 'Solicitante', 'Fecha'],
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
                ['Unidad', 'Estado', 'Solicitante', 'Decidido por', 'Motivo', 'Fecha'],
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
                ['Tipo', 'Resumen', 'Usuario', 'Datos', 'Fecha'],
                array_map(static fn (array $item): array => [
                    $item['tipo'],
                    $item['resumen'],
                    $item['usuario'] ?? '-',
                    $item['datos'] === [] ? '-' : json_encode($item['datos'], JSON_UNESCAPED_UNICODE),
                    $item['creado_en'] ?? '-',
                ], $contenido->cambiosUnidad()),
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
                ['Título', 'Inicio', 'Fin', 'Creada por'],
                array_map(static fn (array $item): array => [
                    $item['titulo'],
                    $item['fecha_inicio'] ?? '-',
                    $item['fecha_fin'] ?? '-',
                    $item['creado_por'] ?? '-',
                ], $contenido->votacionesIniciadas()),
            )
            .$this->tabla(
                'Votos emitidos',
                ['Votación', 'Opción', 'Votante', 'Unidades', 'Fecha'],
                array_map(static fn (array $item): array => [
                    $item['votacion'],
                    $item['opcion'],
                    $item['usuario'] ?? '-',
                    implode(', ', $item['unidades']),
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
    private function tabla(string $titulo, array $headers, array $filas): string
    {
        $html = '<h2>'.e($titulo).'</h2>';

        if ($filas === []) {
            return $html.'<p class="vacio">Sin registros.</p>';
        }

        $html .= '<table><thead><tr>';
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
            table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
            th { background: #e2e8f0; color: #0f172a; text-align: left; padding: 4px; border: 0.5px solid #cbd5e1; font-size: 8px; }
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
