<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento de archivos subidos
    |--------------------------------------------------------------------------
    |
    | `driver` selecciona la implementación del puerto AlmacenArchivos.
    | `disco` es el disco de Laravel donde se guardan las imágenes y los
    | adjuntos de comunicados. Para S3: `ARCHIVOS_DRIVER=s3`,
    | `ARCHIVOS_DISCO=s3` y el disco `s3` de config/filesystems.php.
    |
    */

    'driver' => env('ARCHIVOS_DRIVER', 'local'),

    'disco' => env('ARCHIVOS_DISCO', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Límite por archivo
    |--------------------------------------------------------------------------
    |
    | Se valida en cada controlador con `max:archivos.max_kb`. El contenedor
    | no incluye GD ni Imagick, por lo que no se redimensiona ni comprime.
    |
    */

    'max_kb' => (int) env('ARCHIVOS_MAX_KB', 15360),

    /*
    |--------------------------------------------------------------------------
    | Carpetas administradas
    |--------------------------------------------------------------------------
    |
    | El comando `archivos:limpiar-huerfanos` solo revisa estas carpetas y
    | nunca borra un archivo que esté referenciado por un registro.
    |
    */

    'carpetas' => [
        'paquetes',
        'servicios',
        'marketplace',
        'comunicados',
    ],

    /*
    |--------------------------------------------------------------------------
    | Documentos del asistente
    |--------------------------------------------------------------------------
    |
    | El asistente necesita una ruta física para extraer el texto del PDF.
    | Sus documentos se mantienen en un disco local, separados del almacén
    | de imágenes, aunque `driver` apunte a S3.
    |
    */

    'documentos_disco' => env('ARCHIVOS_DOCUMENTOS_DISCO', 'public'),

];
