<?php

$entorno = env('APP_ENV', 'production');
$driverPorDefecto = in_array($entorno, ['local', 'testing'], true) ? 'log' : 'resend';

return [
    'driver' => env('CORREO_DRIVER', $driverPorDefecto),
];
