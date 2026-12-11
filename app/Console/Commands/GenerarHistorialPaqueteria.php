<?php

namespace App\Console\Commands;

use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\UseCases\GuardarHistorialPaqueteriaUseCase;
use Features\Superadmin\Domain\Entities\EstadoProyecto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Guarda los PDF de historial de paquetería: el diario de ayer y, el día 1
 * de cada mes, el mensual del mes calendario anterior.
 */
final class GenerarHistorialPaqueteria extends Command
{
    protected $signature = 'reportes:generar-historial-paqueteria
                            {--tipo=todos : diario, mensual o todos}
                            {--fecha= : Día del reporte diario (YYYY-MM-DD); por defecto, ayer}
                            {--periodo= : Mes del reporte mensual (YYYY-MM); por defecto, el mes anterior si hoy es día 1}
                            {--proyecto= : ID del proyecto}
                            {--force : Regenera el PDF si ya existe}';

    protected $description = 'Guarda los PDF diario y mensual con los ingresos y retiros de paquetes.';

    public function handle(GuardarHistorialPaqueteriaUseCase $guardar): int
    {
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

        $pendientes = [];

        if ($tipo !== PeriodoPagos::MENSUAL) {
            $pendientes[] = [PeriodoPagos::DIARIO, $fecha];
        }

        if ($tipo !== PeriodoPagos::DIARIO) {
            if (is_string($periodo) && $periodo !== '') {
                $pendientes[] = [PeriodoPagos::MENSUAL, $periodo];
            } elseif ($hoy->day === 1) {
                $pendientes[] = [PeriodoPagos::MENSUAL, $hoy->subMonthNoOverflow()->format('Y-m')];
            }
        }

        $generados = 0;
        $omitidos = 0;
        $fallidos = 0;

        foreach ($proyectos as $proyecto) {
            $proyectoId = (string) $proyecto->getKey();

            if (in_array('paqueteria', (array) ($proyecto->modulos_deshabilitados ?? []), true)) {
                continue;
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
                    Log::error('No se pudo guardar el historial de paquetería.', [
                        'proyecto_id' => $proyectoId,
                        'tipo' => $tipoReporte,
                        'clave' => $clave,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }

        $this->info("Historiales de paquetería guardados: {$generados}; ya existían: {$omitidos}; fallidos: {$fallidos}.");

        return $fallidos > 0 ? self::FAILURE : self::SUCCESS;
    }
}
