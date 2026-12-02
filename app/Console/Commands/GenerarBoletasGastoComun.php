<?php

namespace App\Console\Commands;

use App\Models\ConfiguracionGastoComun;
use Features\GastosComunes\Domain\Exceptions\ConfiguracionGastoComunInvalidaException;
use Features\GastosComunes\Domain\UseCases\GenerarBoletasGastoComunUseCase;
use Illuminate\Console\Command;

final class GenerarBoletasGastoComun extends Command
{
    protected $signature = 'gastos:generar-boletas
                            {--periodo= : Período a generar en formato YYYY-MM}
                            {--proyecto= : ID del proyecto a generar}';

    protected $description = 'Genera las boletas mensuales de gasto común según la configuración de cada proyecto.';

    public function handle(GenerarBoletasGastoComunUseCase $generarBoletas): int
    {
        $periodo = $this->option('periodo');
        $proyecto = $this->option('proyecto');

        if ($periodo !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $periodo) !== 1) {
            $this->error('El período debe tener formato YYYY-MM.');

            return self::FAILURE;
        }

        $hoy = now('America/Santiago');
        $periodo = $periodo !== null ? (string) $periodo : $hoy->format('Y-m');

        $consulta = ConfiguracionGastoComun::query();

        if ($proyecto !== null) {
            $consulta->where('proyecto_id', (string) $proyecto);
        } elseif ($this->option('periodo') === null) {
            $consulta->where('dia_generacion', $hoy->day);
        }

        $configuraciones = $consulta->get();

        if ($configuraciones->isEmpty()) {
            $this->info('No hay configuraciones de gasto común para generar.');

            return self::SUCCESS;
        }

        $generados = 0;
        $omitidos = 0;

        foreach ($configuraciones as $configuracion) {
            try {
                $periodoGenerado = $generarBoletas->execute(
                    (string) $configuracion->proyecto_id,
                    $periodo,
                    null,
                );

                $this->info(
                    "Proyecto {$configuracion->proyecto_id} período {$periodoGenerado->periodoNombre()}: "
                    .$periodoGenerado->boletasGeneradas().' boleta(s).',
                );
                $generados++;
            } catch (ConfiguracionGastoComunInvalidaException $exception) {
                $this->warn(
                    "Proyecto {$configuracion->proyecto_id}: {$exception->getMessage()}",
                );
                $omitidos++;
            }
        }

        $this->info("Proyectos procesados: {$generados}; omitidos: {$omitidos}.");

        return self::SUCCESS;
    }
}
