<?php

namespace Features\Reportes\Data\Repositories;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class AlmacenReportesDisco implements AlmacenReportesInterface
{
    public function __construct(private readonly string $disco) {}

    public function guardar(string $ruta, string $contenido): void
    {
        $guardado = Storage::disk($this->disco)->put($ruta, $contenido);

        if (! $guardado) {
            throw new RuntimeException('No se pudo guardar el reporte en el almacenamiento.');
        }
    }

    public function contenido(string $ruta): ?string
    {
        $disco = Storage::disk($this->disco);

        if (! $disco->exists($ruta)) {
            return null;
        }

        return $disco->get($ruta);
    }

    public function existe(string $ruta): bool
    {
        return Storage::disk($this->disco)->exists($ruta);
    }

    public function tamano(string $ruta): ?int
    {
        try {
            return Storage::disk($this->disco)->exists($ruta)
                ? (int) Storage::disk($this->disco)->size($ruta)
                : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function ultimaModificacion(string $ruta): ?string
    {
        try {
            $timestamp = Storage::disk($this->disco)->exists($ruta)
                ? Storage::disk($this->disco)->lastModified($ruta)
                : null;

            return $timestamp !== null
                ? now()->setTimestamp((int) $timestamp)->toIso8601String()
                : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** @return string[] */
    public function listar(string $prefijo): array
    {
        try {
            return Storage::disk($this->disco)->allFiles(trim($prefijo, '/'));
        } catch (Throwable) {
            return [];
        }
    }

    public function eliminar(string $ruta): void
    {
        $disco = Storage::disk($this->disco);

        if ($disco->exists($ruta)) {
            $disco->delete($ruta);
        }
    }

    public function urlTemporal(string $ruta, int $minutos): ?string
    {
        try {
            return Storage::disk($this->disco)->temporaryUrl(
                $ruta,
                now()->addMinutes(max(1, $minutos)),
            );
        } catch (Throwable) {
            return null;
        }
    }
}
