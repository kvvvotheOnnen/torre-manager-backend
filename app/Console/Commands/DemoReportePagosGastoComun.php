<?php

namespace App\Console\Commands;

use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use DateInterval;
use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfPagosGastoComunInterface;
use Features\Reportes\Domain\Entities\FilaPagoGastoComun;
use Features\Reportes\Domain\Entities\MetricasPagosGastoComun;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReportePagosGastoComun;
use Features\Reportes\Domain\Entities\ReportePagosGuardado;
use Features\Reportes\Domain\UseCases\ConsultarPagosGastoComunUseCase;
use Illuminate\Console\Command;

/**
 * Herramienta de pruebas: guarda como reporte mensual un PDF con pagos
 * FALSOS armados en memoria, para revisar el formato completo. No escribe
 * nada en la base de datos. No corre en producción.
 */
final class DemoReportePagosGastoComun extends Command
{
    protected $signature = 'reportes:demo-pagos-gastos-comunes
                            {proyecto : ID del proyecto}
                            {periodo : Período mensual (YYYY-MM)}
                            {--force : Reemplaza el PDF si ya existe}';

    protected $description = 'Guarda un reporte mensual de pagos de gastos comunes con datos de prueba (solo para pruebas; no toca la base de datos).';

    public function handle(
        ConsultarPagosGastoComunUseCase $consultar,
        GeneradorPdfPagosGastoComunInterface $generador,
        AlmacenReportesInterface $almacen,
    ): int {
        if (app()->environment('production')) {
            $this->error('Este comando genera datos de prueba y no se puede usar en producción.');

            return self::FAILURE;
        }

        $proyectoId = (string) $this->argument('proyecto');
        $proyecto = Proyecto::query()->find($proyectoId);

        if ($proyecto === null) {
            $this->error('El proyecto no existe.');

            return self::FAILURE;
        }

        $zona = (string) config('reportes.zona', 'America/Santiago');
        $rango = $consultar->rango($proyectoId, PeriodoPagos::MENSUAL, (string) $this->argument('periodo'), $zona);
        $ruta = ReportePagosGuardado::ruta((string) config('reportes.prefijo', 'reportes'), $proyectoId, PeriodoPagos::MENSUAL, $rango->clave());

        if ($almacen->existe($ruta) && ! $this->option('force')) {
            $this->warn('Ya existe un reporte guardado para ese período. Usa --force para reemplazarlo.');

            return self::FAILURE;
        }

        $unidades = UnidadPrincipal::query()
            ->with('agrupacion')
            ->whereHas('agrupacion', fn ($q) => $q->where('proyecto_id', $proyectoId))
            ->orderBy('id')
            ->get()
            ->map(fn (UnidadPrincipal $u): string => trim(($u->agrupacion?->nombre ? $u->agrupacion->nombre.' - ' : '').$u->identificador))
            ->all();

        if ($unidades === []) {
            $this->error('El proyecto no tiene unidades.');

            return self::FAILURE;
        }

        $reporte = $this->reporteFalso((string) $proyecto->nombre, $rango, $unidades);
        $almacen->guardar($ruta, $generador->generar($reporte));

        $this->info("Reporte de PRUEBA guardado: {$ruta}");
        $this->info(sprintf(
            '%d pagos falsos · %d de %d unidades pagaron · %d multadas (%d pagaron la multa).',
            count($reporte->filas()),
            $reporte->metricas()->unidadesPagaron(),
            $reporte->metricas()->unidadesBase(),
            $reporte->metricas()->unidadesMultadas(),
            $reporte->metricas()->multadasPagaron(),
        ));

        return self::SUCCESS;
    }

    /** @param string[] $unidades */
    private function reporteFalso(string $proyecto, PeriodoPagos $rango, array $unidades): ReportePagosGastoComun
    {
        mt_srand(crc32($proyecto.$rango->clave()));

        // Barajado determinista (Fisher-Yates con semilla fija por proyecto y período).
        $orden = array_values($unidades);
        for ($i = count($orden) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$orden[$i], $orden[$j]] = [$orden[$j], $orden[$i]];
        }

        $total = count($orden);
        $pagan = array_slice($orden, 0, (int) round($total * 0.76));
        $multadas = array_slice($orden, (int) round($total * 0.71), max(1, (int) round($total * 0.08)));
        $multaPagada = array_values(array_intersect($multadas, $pagan));

        $dias = (int) $rango->inicio()->diff($rango->fin())->days;
        $pagos = [];

        foreach ($pagan as $unidad) {
            $multa = in_array($unidad, $multaPagada, true) ? mt_rand(10, 50) * 1000 : 0;
            $gasto = mt_rand(450, 1200) * 100;
            // Un día del período, entre las 07:00 y las 23:00.
            $momento = $rango->inicio()->add(new DateInterval('P'.mt_rand(0, $dias - 1).'DT'.mt_rand(7 * 3600, 23 * 3600 - 1).'S'));
            $pagos[] = [$momento, new FilaPagoGastoComun($unidad, $multa, $gasto + $multa, $momento->format('d/m/Y H:i'))];
        }

        usort($pagos, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        return new ReportePagosGastoComun(
            proyectoNombre: $proyecto,
            periodo: $rango,
            filas: array_column($pagos, 1),
            metricas: new MetricasPagosGastoComun(
                unidadesBase: $total,
                unidadesPagaron: count($pagan),
                unidadesMultadas: count($multadas),
                multadasPagaron: count($multaPagada),
            ),
        );
    }
}
