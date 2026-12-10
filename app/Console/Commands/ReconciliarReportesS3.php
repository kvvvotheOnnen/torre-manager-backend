<?php

namespace App\Console\Commands;

use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\EstadoReporteDiario;
use Features\Reportes\Domain\Repositories\ReporteDiarioRepositoryInterface;
use Illuminate\Console\Command;

final class ReconciliarReportesS3 extends Command
{
    protected $signature = 'reportes:reconciliar-s3
                            {--proyecto= : ID del proyecto a reconciliar}
                            {--fecha= : Fecha a reconciliar en formato YYYY-MM-DD}';

    protected $description = 'Reconstruye la metadata de reportes desde los PDFs existentes en el almacenamiento.';

    public function handle(
        AlmacenReportesInterface $almacen,
        ReporteDiarioRepositoryInterface $reportes,
    ): int {
        $prefijo = trim((string) config('reportes.prefijo', 'reportes'), '/');
        $proyectoFiltro = $this->option('proyecto');
        $fechaFiltro = $this->option('fecha');

        if ($fechaFiltro !== null) {
            $parseada = CarbonImmutable::createFromFormat('!Y-m-d', (string) $fechaFiltro);

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $fechaFiltro) !== 1
                || $parseada === false
                || $parseada->format('Y-m-d') !== (string) $fechaFiltro) {
                $this->error('La fecha debe ser una fecha real en formato YYYY-MM-DD.');

                return self::FAILURE;
            }
        }

        $patron = '#^'.preg_quote($prefijo, '#').'/(\d+)/(\d{4}-\d{2}-\d{2})\.pdf$#';
        $creados = 0;
        $actualizados = 0;
        $omitidos = 0;
        $invalidos = 0;

        foreach ($almacen->listar($prefijo) as $ruta) {
            if (preg_match($patron, $ruta, $partes) !== 1) {
                $invalidos++;

                continue;
            }

            $proyectoId = $partes[1];
            $fecha = $partes[2];

            if ($proyectoFiltro !== null && (string) $proyectoFiltro !== $proyectoId) {
                continue;
            }

            if ($fechaFiltro !== null && (string) $fechaFiltro !== $fecha) {
                continue;
            }

            if (! Proyecto::query()->whereKey($proyectoId)->exists()) {
                $this->warn("Proyecto {$proyectoId} no existe; se omite {$ruta}.");
                $omitidos++;

                continue;
            }

            $existente = $reportes->buscar($proyectoId, $fecha);

            if ($existente !== null
                && $existente->estado() === EstadoReporteDiario::Generado
                && $existente->ruta() !== null
                && $almacen->existe($existente->ruta())) {
                $omitidos++;

                continue;
            }

            $reportes->guardar(
                proyectoId: $proyectoId,
                fecha: $fecha,
                estado: EstadoReporteDiario::Generado,
                ruta: $ruta,
                tamano: $almacen->tamano($ruta),
                origen: 'recuperado_s3',
            );

            if ($existente === null) {
                $creados++;
            } else {
                $actualizados++;
            }
        }

        $this->info(
            "Reconciliación completada: {$creados} creados, {$actualizados} actualizados, "
            ."{$omitidos} omitidos, {$invalidos} rutas inválidas."
        );

        return self::SUCCESS;
    }
}
