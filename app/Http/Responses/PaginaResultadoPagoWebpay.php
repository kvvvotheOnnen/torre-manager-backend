<?php

namespace App\Http\Responses;

use Illuminate\Http\Response as HttpResponse;

final class PaginaResultadoPagoWebpay
{
    public static function crear(
        string $origen,
        ?string $estado,
        ?int $monto = null,
        ?string $referencia = null,
    ): HttpResponse {
        $estado = $estado ?? 'error';
        $aprobado = $estado === 'aprobado';

        [$titulo, $mensaje, $tono] = match ($estado) {
            'aprobado' => [
                'Pago aprobado',
                'Tu pago fue confirmado correctamente.',
                '#22c55e',
            ],
            'rechazado' => [
                'Pago rechazado',
                'El pago no fue autorizado. No se realizó ningún cobro a tu tarjeta.',
                '#ef4444',
            ],
            'cancelado' => [
                'Pago cancelado',
                'El pago fue cancelado antes de finalizar.',
                '#f59e0b',
            ],
            'expirado' => [
                'Pago expirado',
                'El plazo para pagar venció.',
                '#f59e0b',
            ],
            default => [
                'No pudimos confirmar el pago',
                'No se pudo obtener el resultado del pago.',
                '#94a3b8',
            ],
        };

        $simbolo = match ($estado) {
            'aprobado' => '✓',
            'rechazado' => '✕',
            'cancelado', 'expirado' => '!',
            default => 'i',
        };

        $volver = $origen === 'reservas'
            ? (string) config('transbank.frontend_reservas_url')
            : (string) config('transbank.frontend_gastos_url');

        $volverSeguro = e($volver);
        $tituloSeguro = e($titulo);
        $mensajeSeguro = e($mensaje);
        $referenciaSeguro = e((string) ($referencia ?? ''));
        $montoSeguro = $monto !== null && $monto > 0
            ? '$'.number_format($monto, 0, ',', '.')
            : '';
        $autoCerrar = $aprobado ? 'true' : 'false';
        $fallbackInicial = $aprobado ? 'none' : 'flex';
        $referenciaHtml = $referenciaSeguro !== ''
            ? '<p class="ref">Referencia: '.$referenciaSeguro.'</p>'
            : '';
        $montoHtml = $montoSeguro !== ''
            ? '<p class="monto">'.$montoSeguro.'</p>'
            : '';

        $html = <<<HTML
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$tituloSeguro}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            color: #f3f6fc;
            background:
                radial-gradient(circle at 78% 18%, rgba(34, 197, 94, 0.14), transparent 42%),
                radial-gradient(circle at 18% 82%, rgba(47, 91, 255, 0.22), transparent 46%),
                linear-gradient(135deg, #060a12 0%, #0b1424 55%, #131f3a 100%);
        }
        .card {
            width: min(100%, 440px);
            padding: 32px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 24px;
            background: rgba(10, 18, 32, 0.82);
            box-shadow: 0 24px 70px rgba(0, 0, 0, 0.4);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            margin-bottom: 18px;
            border-radius: 20px;
            color: {$tono};
            background: {$tono}22;
            border: 1px solid {$tono}66;
            font-size: 30px;
            font-weight: 700;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 24px;
            letter-spacing: -0.3px;
        }
        p {
            margin: 0 auto 10px;
            max-width: 36ch;
            line-height: 1.5;
            color: rgba(243, 246, 252, 0.72);
        }
        .monto {
            margin-top: 18px;
            font-size: 28px;
            font-weight: 700;
            color: #f3f6fc;
        }
        .ref {
            font-size: 12px;
            color: rgba(243, 246, 252, 0.45);
        }
        .acciones {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 24px;
        }
        a, button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 46px;
            padding: 0 18px;
            border-radius: 14px;
            border: 1px solid transparent;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            font-family: inherit;
        }
        a {
            color: #06111f;
            background: #f5b544;
        }
        button {
            color: #f3f6fc;
            background: transparent;
            border-color: rgba(255, 255, 255, 0.18);
        }
        #fallback {
            display: {$fallbackInicial};
            flex-direction: column;
            gap: 10px;
        }
        .nota {
            margin-top: 18px;
            font-size: 12px;
            color: rgba(243, 246, 252, 0.45);
        }
    </style>
</head>
<body>
    <main class="card" role="status" aria-live="polite">
        <div class="badge">{$simbolo}</div>
        <h1>{$tituloSeguro}</h1>
        <p>{$mensajeSeguro}</p>
        {$montoHtml}
        {$referenciaHtml}
        <div id="fallback">
            <div class="acciones">
                <a href="{$volverSeguro}">Volver a la aplicación</a>
                <button type="button" onclick="window.close()">Cerrar esta ventana</button>
            </div>
            <p class="nota">Si esta ventana no se cierra automáticamente, usa “Volver a la aplicación”.</p>
        </div>
    </main>
    <script>
        (function () {
            var autoCerrar = {$autoCerrar};

            if (!autoCerrar) {
                return;
            }

            try {
                if (window.opener) {
                    window.opener.focus();
                }
            } catch (error) {
                // El navegador puede bloquear el acceso al opener.
            }

            window.close();

            window.setTimeout(function () {
                var fallback = document.getElementById('fallback');
                if (fallback) {
                    fallback.style.display = 'flex';
                }
            }, 350);
        })();
    </script>
</body>
</html>
HTML;

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
