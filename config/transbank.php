<?php

$frontendUrl = rtrim(
    (string) env('FRONTEND_URL', env('APP_URL')),
    '/',
);

return [
    'environment' => env('TBK_ENVIRONMENT', 'integration'),
    'commerce_code' => env('TBK_COMMERCE_CODE'),
    'api_key_secret' => env('TBK_API_KEY_SECRET'),
    'return_url' => env('TBK_RETURN_URL', env('APP_URL').'/api/pagos/webpay/retorno'),
    'return_url_reservas' => env(
        'TBK_RETURN_URL_RESERVAS',
        env('APP_URL').'/api/pagos/reservas/retorno',
    ),
    'frontend_url' => $frontendUrl,
    'frontend_result_url' => env(
        'TBK_FRONTEND_RESULT_URL',
        $frontendUrl.'/#/pago/resultado',
    ),
    'frontend_reservas_url' => env(
        'FRONTEND_RESERVAS_URL',
        $frontendUrl.'/#/reservas',
    ),
    'frontend_gastos_url' => env(
        'FRONTEND_GASTOS_URL',
        $frontendUrl.'/#/residente/gastos-comunes',
    ),
];
