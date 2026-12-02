<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Zona horaria operativa
    |--------------------------------------------------------------------------
    |
    | La aplicación guarda timestamps en UTC, pero los límites de visita se
    | interpretan en la hora local del condominio.
    |
    */
    'zona_horaria' => env('CONTROL_ACCESO_ZONA_HORARIA', 'America/Santiago'),

    /*
    |--------------------------------------------------------------------------
    | Estacionamiento de visitas
    |--------------------------------------------------------------------------
    |
    | Hora local hasta la que un vehículo de visita puede ocupar un
    | estacionamiento. La configuración por proyecto puede sobrescribirla
    | desde la pantalla de Control de acceso.
    |
    */
    'hora_limite_estacionamiento_visita' => env('CONTROL_ACCESO_HORA_LIMITE', '22:00'),

    'minutos_tolerancia' => (int) env('CONTROL_ACCESO_TOLERANCIA', 15),
];
