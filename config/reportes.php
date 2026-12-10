<?php

return [
    'disco' => env('REPORTES_DISCO', 'reportes'),
    'prefijo' => env('REPORTES_PREFIJO', 'reportes'),
    'retencion_dias' => (int) env('REPORTES_RETENCION_DIAS', 90),
    'url_ttl_minutos' => (int) env('REPORTES_URL_TTL_MINUTOS', 10),
    'zona' => env('REPORTES_ZONA', 'America/Santiago'),
];
