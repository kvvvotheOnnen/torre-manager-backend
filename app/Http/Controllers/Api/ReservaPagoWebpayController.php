<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\Reservas\Domain\Entities\PagoReserva;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Features\Reservas\Domain\UseCases\CancelarPagoReservaUseCase;
use Features\Reservas\Domain\UseCases\ConfirmarPagoReservaUseCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

final class ReservaPagoWebpayController extends Controller
{
    public function __construct(
        private readonly ReservasRepositoryInterface $repository,
        private readonly ConfirmarPagoReservaUseCase $confirmarPago,
        private readonly CancelarPagoReservaUseCase $cancelarPago,
    ) {}

    public function redirigir(string $token)
    {
        $url = $this->repository->obtenerUrlWebpayPorToken($token);

        if ($url === null || $url === '') {
            abort(404);
        }

        $urlSegura = e($url);
        $tokenSeguro = e($token);

        $html = <<<HTML
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Redirigiendo a Webpay</title>
</head>
<body onload="document.forms[0].submit()">
    <form method="POST" action="{$urlSegura}">
        <input type="hidden" name="token_ws" value="{$tokenSeguro}">
        <noscript>
            <button type="submit">Continuar a Webpay</button>
        </noscript>
    </form>
</body>
</html>
HTML;

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function retorno(Request $request): RedirectResponse
    {
        $pago = null;

        try {
            $token = $request->input('token_ws');

            if (is_string($token) && $token !== '') {
                $pago = $this->confirmarPago->execute($token);
            } else {
                $tokenCancelado = $request->input('TBK_TOKEN');

                if (is_string($tokenCancelado) && $tokenCancelado !== '') {
                    $pago = $this->cancelarPago->execute($tokenCancelado);
                }
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()->away($this->urlResultado($pago));
    }

    private function urlResultado(?PagoReserva $pago): string
    {
        $base = (string) config('transbank.frontend_result_url');
        $parametros = [
            'origen' => 'reserva',
            'pago_id' => $pago?->id(),
            'reserva_id' => $pago?->reservaId(),
            'estado' => $pago?->estado()->value ?? 'error',
            'monto' => $pago?->monto(),
        ];

        $parametros = array_filter(
            $parametros,
            static fn (mixed $valor): bool => $valor !== null && $valor !== '',
        );

        return $base.'?'.http_build_query($parametros);
    }
}
