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

    /**
     * Fila de tarjetas de métricas, para cualquier reporte.
     *
     * @param  array<int, array{0: string, 1: string, 2?: string}>  $tarjetas  [título, valor, detalle]
     */
    private function tarjetasMetricas(array $tarjetas): string
    {
        if ($tarjetas === []) {
            return '';
        }

        $ancho = floor(100 / count($tarjetas));
        $celdas = '';

        foreach ($tarjetas as $tarjeta) {
            $celdas .= '<td class="tarjeta" style="width:'.$ancho.'%">'
                .'<div class="tarjeta-titulo">'.e($tarjeta[0]).'</div>'
                .'<div class="tarjeta-valor">'.e($tarjeta[1]).'</div>'
                .(isset($tarjeta[2]) && $tarjeta[2] !== '' ? '<div class="tarjeta-detalle">'.e($tarjeta[2]).'</div>' : '')
                .'</td>';
        }

        return '<table class="tarjetas"><tr>'.$celdas.'</tr></table>';
    }

    /**
     * Barra comparativa de dos valores (A en verde, B en rojo), con
     * cantidades y porcentajes, para cualquier reporte.
     */
    private function barraComparativa(
        string $titulo,
        int $valorA,
        string $etiquetaA,
        int $valorB,
        string $etiquetaB,
    ): string {
        $total = $valorA + $valorB;
        $porcentajeA = $total > 0 ? (int) round($valorA * 100 / $total) : 0;
        $porcentajeB = $total > 0 ? 100 - $porcentajeA : 0;

        $barra = $total === 0
            ? '<td class="barra-vacia" style="width:100%">Sin datos</td>'
            : ($porcentajeA > 0 ? '<td class="barra-a" style="width:'.$porcentajeA.'%">'.($porcentajeA >= 8 ? $porcentajeA.'%' : '').'</td>' : '')
                .($porcentajeB > 0 ? '<td class="barra-b" style="width:'.$porcentajeB.'%">'.($porcentajeB >= 8 ? $porcentajeB.'%' : '').'</td>' : '');

        return '<div class="comparativa">'
            .'<div class="comparativa-titulo">'.e($titulo).'</div>'
            .'<table class="barra"><tr>'.$barra.'</tr></table>'
            .'<table class="leyenda"><tr>'
            .'<td><span class="punto punto-a"></span>'.e($etiquetaA).': <b>'.$valorA.'</b> ('.$porcentajeA.'%)</td>'
            .'<td class="leyenda-derecha"><span class="punto punto-b"></span>'.e($etiquetaB).': <b>'.$valorB.'</b> ('.$porcentajeB.'%)</td>'
            .'</tr></table>'
            .'</div>';
    }

    /**
     * Columnas verticales con su valor encima y la etiqueta debajo.
     * Un tercer elemento `true` en el par pinta la columna como alerta (rojo).
     *
     * @param  array<int, array{0: string, 1: int, 2?: bool}>  $serie
     * @param  (callable(int): string)|null  $formato  texto del valor (por defecto, el número)
     */
    private function graficoColumnas(string $titulo, array $serie, ?callable $formato = null, string $nota = ''): string
    {
        $maximo = max([0, ...array_map(static fn (array $par): int => $par[1], $serie)]);
        if ($serie === [] || $maximo === 0) {
            return $this->graficoSinDatos($titulo);
        }

        $alturaMaxima = 80;
        $ancho = round(100 / count($serie), 2);
        $valores = '';
        $columnas = '';
        $etiquetas = '';

        foreach ($serie as $par) {
            [$etiqueta, $valor] = $par;
            $clase = ($par[2] ?? false) ? 'col-barra col-barra-alerta' : 'col-barra';
            $texto = $formato !== null ? $formato($valor) : (string) $valor;
            $altura = $valor > 0 ? max(2, (int) round($valor * $alturaMaxima / $maximo)) : 0;
            $valores .= '<td class="col-valor" style="width:'.$ancho.'%">'.($valor > 0 ? e($texto) : '').'</td>';
            $columnas .= '<td class="col-celda" style="height:'.$alturaMaxima.'px">'
                .($altura > 0 ? '<div class="'.$clase.'" style="height:'.$altura.'px"></div>' : '')
                .'</td>';
            $etiquetas .= '<td class="col-etiqueta">'.e($etiqueta).'</td>';
        }

        return '<div class="grafico">'
            .'<div class="comparativa-titulo">'.e($titulo).'</div>'
            .'<table class="columnas"><tr>'.$valores.'</tr><tr>'.$columnas.'</tr><tr>'.$etiquetas.'</tr></table>'
            .($nota !== '' ? '<div class="grafico-nota">'.$nota.'</div>' : '')
            .'</div>';
    }

    /**
     * Barras horizontales para rankings: etiqueta, barra y valor.
     *
     * @param  array<int, array{0: string, 1: int}>  $serie
     * @param  (callable(int): string)|null  $formato  texto del valor (por defecto, el número)
     */
    private function graficoBarras(string $titulo, array $serie, ?callable $formato = null): string
    {
        $maximo = max([0, ...array_map(static fn (array $par): int => $par[1], $serie)]);
        if ($serie === [] || $maximo === 0) {
            return $this->graficoSinDatos($titulo);
        }

        $filas = '';
        foreach ($serie as [$etiqueta, $valor]) {
            $porcentaje = max(1, (int) round($valor * 100 / $maximo));
            $filas .= '<tr>'
                .'<td class="barras-etiqueta">'.e($etiqueta).'</td>'
                .'<td class="barras-pista"><div class="barras-relleno" style="width:'.$porcentaje.'%"></div></td>'
                .'<td class="barras-valor">'.e($formato !== null ? $formato($valor) : (string) $valor).'</td>'
                .'</tr>';
        }

        return '<div class="grafico">'
            .'<div class="comparativa-titulo">'.e($titulo).'</div>'
            .'<table class="barras">'.$filas.'</table>'
            .'</div>';
    }

    private function graficoSinDatos(string $titulo): string
    {
        return '<div class="grafico">'
            .'<div class="comparativa-titulo">'.e($titulo).'</div>'
            .'<table class="barra"><tr><td class="barra-vacia" style="width:100%">Sin datos</td></tr></table>'
            .'</div>';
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
            .tarjetas { border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 8px; }
            .tarjeta { background: #f1f5f9; border: 0.5px solid #cbd5e1; padding: 6px 8px; vertical-align: top; }
            tr:nth-child(even) td.tarjeta { background: #f1f5f9; }
            .tarjeta-titulo { font-size: 7.5px; color: #64748b; text-transform: uppercase; letter-spacing: 0.3px; }
            .tarjeta-valor { font-size: 14px; font-weight: bold; color: #0f172a; margin-top: 2px; }
            .tarjeta-detalle { font-size: 7.5px; color: #64748b; margin-top: 1px; }
            .comparativa { margin: 4px 0 10px; }
            .comparativa-titulo { font-size: 9px; font-weight: bold; color: #0f172a; margin-bottom: 3px; }
            .barra { table-layout: fixed; border-collapse: collapse; margin: 0; }
            .barra td { height: 14px; padding: 0 4px; border: none; color: #ffffff; font-size: 7.5px; font-weight: bold; text-align: center; }
            .barra .barra-a, tr:nth-child(even) .barra-a { background: #16a34a; }
            .barra .barra-b, tr:nth-child(even) .barra-b { background: #dc2626; }
            .barra .barra-vacia { background: #e2e8f0; color: #64748b; }
            .leyenda { margin: 2px 0 0; }
            .leyenda td { border: none; padding: 1px 0; font-size: 8px; color: #334155; background: none; }
            .leyenda-derecha { text-align: right; }
            .punto { display: inline-block; width: 7px; height: 7px; margin-right: 3px; }
            .punto-a { background: #16a34a; }
            .punto-b { background: #dc2626; }
            .grafico { margin: 4px 0 12px; page-break-inside: avoid; }
            .columnas { table-layout: fixed; border-collapse: collapse; margin: 0; }
            .columnas td, .columnas tr:nth-child(even) td { border: none; background: none; padding: 0 1px; text-align: center; }
            .columnas .col-valor { font-size: 6.5px; color: #334155; vertical-align: bottom; height: 9px; }
            .columnas .col-celda { vertical-align: bottom; border-bottom: 0.5px solid #94a3b8; }
            .col-barra { background: #2563eb; width: 80%; margin: 0 auto; }
            .col-barra-alerta { background: #dc2626; }
            .grafico-nota { font-size: 7.5px; color: #64748b; margin-top: 3px; }
            .punto-azul { background: #2563eb; }
            .columnas .col-etiqueta { font-size: 6px; color: #64748b; padding-top: 2px; }
            .barras { border-collapse: collapse; margin: 0; }
            .barras td, .barras tr:nth-child(even) td { border: none; background: none; padding: 2px 4px; vertical-align: middle; }
            .barras .barras-etiqueta { width: 28%; font-size: 8px; color: #334155; }
            .barras .barras-pista { width: 62%; }
            .barras-relleno { background: #2563eb; height: 10px; }
            .barras .barras-valor { width: 10%; font-size: 8px; font-weight: bold; text-align: right; }
            .aviso-parcial { background: #fef3c7; border: 0.5px solid #f59e0b; color: #92400e; padding: 5px 8px; margin: 4px 0 8px; font-size: 8.5px; font-weight: bold; }
            CSS;
    }

    private static function clp(int $valor): string
    {
        return '$'.number_format($valor, 0, ',', '.');
    }
}
