<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\PaginaResultadoPagoWebpay;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\GastosComunes\Domain\UseCases\CancelarPagoGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\ConfirmarPagoGastoComunUseCase;
use Illuminate\Http\Request;
use Throwable;

final class PagoWebpayController extends Controller
{
    public function __construct(
        private readonly GastosComunesRepositoryInterface $repository,
        private readonly ConfirmarPagoGastoComunUseCase $confirmarPago,
        private readonly CancelarPagoGastoComunUseCase $cancelarPago,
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

    public function retorno(Request $request): \Illuminate\Http\Response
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

        return PaginaResultadoPagoWebpay::crear(
            origen: 'gastos',
            estado: $pago?->estado()->value,
            monto: $pago?->monto(),
            referencia: $pago?->id(),
        );
    }
}
