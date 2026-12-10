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
