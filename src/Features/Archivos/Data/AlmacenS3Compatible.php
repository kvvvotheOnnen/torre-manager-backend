<?php

namespace Features\Archivos\Data;

use Features\Archivos\Domain\Contracts\AlmacenArchivos;

/**
 * Almacén para S3 o servicios compatibles (Garage, MinIO, Wasabi).
 *
 * `FabricaAlmacenes` lo construye cuando `ARCHIVOS_DRIVER=s3`; el disco `s3`
 * se define en `config/filesystems.php`. Los documentos del asistente no
 * usan esta implementación: `AppServiceProvider` los mantiene en un disco
 * local porque necesitan una ruta física para extraer texto.
 *
 * Como el contrato solo habla de rutas lógicas y contenido, cambiar de disco
 * no altera controladores, modelos ni el cliente Flutter.
 */
final class AlmacenS3Compatible implements AlmacenArchivos
{
    private readonly AlmacenEnDisco $almacen;

    public function __construct(string $disco = 's3')
    {
        $this->almacen = new AlmacenEnDisco($disco);
    }

    public function guardar(string $contenido, string $nombreOriginal, string $carpeta): string
    {
        return $this->almacen->guardar($contenido, $nombreOriginal, $carpeta);
    }

    public function reemplazar(
        ?string $rutaAnterior,
        string $contenido,
        string $nombreOriginal,
        string $carpeta,
    ): string {
        return $this->almacen->reemplazar($rutaAnterior, $contenido, $nombreOriginal, $carpeta);
    }

    public function eliminar(?string $ruta): void
    {
        $this->almacen->eliminar($ruta);
    }

    public function url(?string $ruta): ?string
    {
        return $this->almacen->url($ruta);
    }

    public function existe(?string $ruta): bool
    {
        return $this->almacen->existe($ruta);
    }

    public function rutaFisica(string $ruta): ?string
    {
        return null;
    }
}
