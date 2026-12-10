<?php

namespace App\Console\Commands;

use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\UseCases\GuardarReportePagosGastoComunUseCase;
use Features\Superadmin\Domain\Entities\EstadoProyecto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Guarda los PDF de pagos de gasto común: el diario de ayer y, el día de
 * corte de cada proyecto, el mensual del período que acaba de cerrar.
 */
final class GenerarReportesPagosGastoComun extends Command
{
    protected $signature = 'reportes:generar-pagos-gastos-comunes
                            {--tipo=todos : diario, mensual o todos}
                            {--fecha= : Día del reporte diario (YYYY-MM-DD); por defecto, ayer}
                            {--periodo= : Período mensual (YYYY-MM); por defecto, el que cierra hoy según el día de corte}
                            {--proyecto= : ID del proyecto}
                            {--force : Regenera el PDF si ya existe}';

    protected $description = 'Guarda los reportes PDF diario y mensual de pagos de gastos comunes en el almacenamiento de reportes.';

    public function handle(
        GuardarReportePagosGastoComunUseCase $guardar,
        GastosComunesRepositoryInterface $gastosComunes,
    ): int {
        $tipo = (string) $this->option('tipo');

        if (! in_array($tipo, ['todos', PeriodoPagos::DIARIO, PeriodoPagos::MENSUAL], true)) {
            $this->error('El tipo debe ser diario, mensual o todos.');

            return self::FAILURE;
        }

        $zona = (string) config('reportes.zona', 'America/Santiago');
        $prefijo = (string) config('reportes.prefijo', 'reportes');
        $hoy = CarbonImmutable::now($zona);
        $fecha = (string) ($this->option('fecha') ?: $hoy->subDay()->format('Y-m-d'));
        $periodo = $this->option('periodo');

        $proyectos = $this->option('proyecto') !== null
            ? Proyecto::query()->whereKey($this->option('proyecto'))->get()
            : Proyecto::query()
                ->where('estado', EstadoProyecto::Completo->value)
                ->orderBy('id')
                ->get();

        $generados = 0;
        $omitidos = 0;
        $fallidos = 0;

        foreach ($proyectos as $proyecto) {
            $proyectoId = (string) $proyecto->getKey();

            if (in_array('gastos_comunes', (array) ($proyecto->modulos_deshabilitados ?? []), true)) {
                continue;
            }

            $pendientes = [];

            if ($tipo !== PeriodoPagos::MENSUAL) {
                $pendientes[] = [PeriodoPagos::DIARIO, $fecha];
            }

            if ($tipo !== PeriodoPagos::DIARIO) {
                if (is_string($periodo) && $periodo !== '') {
                    $pendientes[] = [PeriodoPagos::MENSUAL, $periodo];
                } elseif ($hoy->day === $gastosComunes->obtenerConfiguracion($proyectoId)->diaCorte()) {
                    // Hoy cierra el período del mes en curso (fin exclusivo = hoy 00:00).
                    $pendientes[] = [PeriodoPagos::MENSUAL, $hoy->format('Y-m')];
                }
            }

            foreach ($pendientes as [$tipoReporte, $clave]) {
                try {
                    $nuevo = $guardar->execute(
                        $proyectoId,
                        $tipoReporte,
                        $clave,
                        $zona,
                        $prefijo,
                        (bool) $this->option('force'),
                    );
                    $nuevo ? $generados++ : $omitidos++;
                    $this->info("Proyecto {$proyectoId} · {$tipoReporte} {$clave}: ".($nuevo ? 'guardado' : 'ya existía'));
                } catch (\Throwable $exception) {
                    $fallidos++;
                    $this->warn("Proyecto {$proyectoId} · {$tipoReporte} {$clave}: {$exception->getMessage()}");
                    Log::error('No se pudo guardar el reporte de pagos de gasto común.', [
                        'proyecto_id' => $proyectoId,
                        'tipo' => $tipoReporte,
                        'clave' => $clave,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }

        $this->info("Reportes de pagos guardados: {$generados}; ya existían: {$omitidos}; fallidos: {$fallidos}.");

        return $fallidos > 0 ? self::FAILURE : self::SUCCESS;
    }
}
