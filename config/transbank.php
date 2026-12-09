<?php

return [
    'environment' => env('TBK_ENVIRONMENT', 'integration'),
    'commerce_code' => env('TBK_COMMERCE_CODE'),
    'api_key_secret' => env('TBK_API_KEY_SECRET'),
    'return_url' => env('TBK_RETURN_URL', env('APP_URL').'/api/pagos/webpay/retorno'),
    'return_url_reservas' => env(
        'TBK_RETURN_URL_RESERVAS',
        env('APP_URL').'/api/pagos/reservas/retorno',
    ),
    'frontend_result_url' => env(
        'TBK_FRONTEND_RESULT_URL',
        env('FRONTEND_URL', env('APP_URL')).'/pago/resultado',
    ),
];
