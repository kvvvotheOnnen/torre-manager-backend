<?php

namespace App\Console\Commands;

use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\UseCases\GenerarReporteDiarioUseCase;
use Features\Superadmin\Domain\Entities\EstadoProyecto;
use Illuminate\Console\Command;

final class GenerarReportesDiarios extends Command
{
    protected $signature = 'reportes:generar-diario
                            {--fecha= : Fecha a generar en formato YYYY-MM-DD}
                            {--proyecto= : ID del proyecto a generar}
                            {--force : Regenera el reporte si ya existe}';

    protected $description = 'Genera los reportes diarios de operaciones por proyecto y los guarda en el almacenamiento de reportes.';

    public function handle(GenerarReporteDiarioUseCase $generar): int
    {
        $zona = (string) config('reportes.zona', 'America/Santiago');
        $fecha = (string) ($this->option('fecha') ?: CarbonImmutable::now($zona)->subDay()->format('Y-m-d'));

        $parseada = CarbonImmutable::createFromFormat('!Y-m-d', $fecha);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1
            || $parseada === false
            || $parseada->format('Y-m-d') !== $fecha) {
            $this->error('La fecha debe ser una fecha real en formato YYYY-MM-DD.');

            return self::FAILURE;
        }

        $proyectoId = $this->option('proyecto');
        $proyectos = $proyectoId !== null
            ? Proyecto::query()->whereKey($proyectoId)->get()
            : Proyecto::query()
                ->where('estado', EstadoProyecto::Completo->value)
                ->orderBy('id')
                ->get();

        if ($proyectos->isEmpty()) {
            $this->info('No hay proyectos para generar reportes.');

            return self::SUCCESS;
        }

        $generados = 0;
        $fallidos = 0;

        foreach ($proyectos as $proyecto) {
            try {
                $reporte = $generar->execute(
                    (string) $proyecto->getKey(),
                    $fecha,
                    (bool) $this->option('force'),
                    'automatico',
                );

                $this->info("Proyecto {$proyecto->getKey()} · {$fecha}: {$reporte->estado()->value}");
                $generados++;
            } catch (\Throwable $exception) {
                $this->warn("Proyecto {$proyecto->getKey()} · {$fecha}: {$exception->getMessage()}");
                $fallidos++;
            }
        }

        $this->info("Reportes generados: {$generados}; fallidos: {$fallidos}.");

        return self::SUCCESS;
    }
}
