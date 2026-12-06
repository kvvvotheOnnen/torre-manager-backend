<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class MigrarArchivosAS3 extends Command
{
    protected $signature = 'archivos:migrar-a-s3
                            {--origen=public : Disco local de origen}
                            {--destino=s3 : Disco S3 de destino}
                            {--dry-run : Lista los archivos que se copiarían sin copiarlos}
                            {--sobrescribir : Sobrescribe objetos que ya existan en el destino}';

    protected $description = 'Copia las imágenes y adjuntos administrados desde un disco local hacia S3';

    public function handle(): int
    {
        $origen = (string) $this->option('origen');
        $destino = (string) $this->option('destino');
        $dryRun = (bool) $this->option('dry-run');
        $sobrescribir = (bool) $this->option('sobrescribir');

        if ($origen === $destino) {
            $this->error('El disco de origen y el de destino deben ser distintos.');

            return self::FAILURE;
        }

        $discoOrigen = Storage::disk($origen);
        $discoDestino = Storage::disk($destino);
        $carpetas = (array) config('archivos.carpetas', []);

        $copiados = 0;
        $omitidos = 0;
        $errores = 0;
        $pendientes = [];

        foreach ($carpetas as $carpeta) {
            foreach ($discoOrigen->allFiles((string) $carpeta) as $ruta) {
                if ($dryRun) {
                    $pendientes[] = $ruta;

                    continue;
                }

                if (! $sobrescribir && $discoDestino->exists($ruta)) {
                    $omitidos++;

                    continue;
                }

                $stream = $discoOrigen->readStream($ruta);

                if ($stream === false) {
                    $errores++;
                    $this->error("No se pudo leer [{$ruta}].");

                    continue;
                }

                try {
                    if (! $discoDestino->writeStream($ruta, $stream)) {
                        $errores++;
                        $this->error("No se pudo escribir [{$ruta}] en el destino.");

                        continue;
                    }

                    $copiados++;
                } catch (Throwable $excepcion) {
                    $errores++;
                    $this->error("Error copiando [{$ruta}]: {$excepcion->getMessage()}");
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }
        }

        if ($dryRun) {
            if ($pendientes === []) {
                $this->info('No hay archivos para copiar.');

                return self::SUCCESS;
            }

            $this->table(['Archivo a copiar'], array_map(static fn (string $ruta): array => [$ruta], $pendientes));
            $this->info(count($pendientes).' archivo(s) se copiarían.');

            return self::SUCCESS;
        }

        $this->info("Copiados: {$copiados}. Omitidos: {$omitidos}. Errores: {$errores}.");

        return $errores > 0 ? self::FAILURE : self::SUCCESS;
    }
}
