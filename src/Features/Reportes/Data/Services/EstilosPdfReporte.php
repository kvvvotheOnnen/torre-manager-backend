<?php

namespace Features\Reportes\Data\Services;

/**
 * Estilos y piezas HTML compartidas por los PDF de reportes (dompdf).
 */
trait EstilosPdfReporte
{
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
