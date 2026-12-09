<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\GastosComunes\Domain\Entities\BoletaGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoCuentaGastoComun;
use Features\GastosComunes\Domain\Entities\PagoGastoComun;
use Features\GastosComunes\Domain\Exceptions\PagoGastoComunInvalidoException;
use Features\GastosComunes\Domain\UseCases\IniciarPagoGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\ListarBoletasResidenteUseCase;
use Features\GastosComunes\Domain\UseCases\ObtenerEstadoCuentaGastoComunUseCase;
use Features\Pagos\Domain\Exceptions\PasarelaWebpayNoConfiguradaException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

final class GastosComunesResidenteController extends Controller
{
    public function __construct(
        private readonly ListarBoletasResidenteUseCase $listarBoletas,
        private readonly IniciarPagoGastoComunUseCase $iniciarPago,
        private readonly ObtenerEstadoCuentaGastoComunUseCase $estadoCuenta,
    ) {}

    public function boletas(Request $request): JsonResponse
    {
        $boletas = $this->listarBoletas->execute(
            $this->usuarioId($request),
            $this->proyectoId($request),
        );

        return response()->json([
            'boletas' => array_map(fn (BoletaGastoComun $boleta): array => $this->serializarBoleta($boleta), $boletas),
        ]);
    }

    public function estadoCuenta(Request $request): JsonResponse
    {
        $estado = $this->estadoCuenta->execute(
            $this->usuarioId($request),
            $this->proyectoId($request),
        );

        return response()->json($this->serializarEstadoCuenta($estado));
    }

    public function pagar(Request $request, string $boleta): JsonResponse
    {
        $datos = $request->validate([
            'incluir_multas' => ['nullable', 'boolean'],
        ]);

        try {
            $pago = $this->iniciarPago->execute(
                $this->usuarioId($request),
                $this->proyectoId($request),
                $boleta,
                (bool) ($datos['incluir_multas'] ?? false),
            );
        } catch (PagoGastoComunInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (PasarelaWebpayNoConfiguradaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'No se pudo iniciar el pago.'], 500);
        }

        return response()->json([
            'pago_id' => $pago->pagoId(),
            'redirect_url' => url('/api/pagos/webpay/redirigir/'.$pago->token()),
            'monto' => $pago->monto(),
        ], 201);
    }

    private function usuarioId(Request $request): string
    {
        return (string) $request->user()->getAuthIdentifier();
    }

    private function proyectoId(Request $request): string
    {
        return (string) ($request->header('X-Proyecto-Id') ?? $request->input('proyecto_id'));
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarBoleta(BoletaGastoComun $boleta): array
    {
        return [
            'id' => $boleta->id(),
            'periodo' => $boleta->periodo(),
            'periodo_nombre' => $boleta->periodoNombre(),
            'unidad_principal_id' => $boleta->unidadPrincipalId(),
            'unidad_identificador' => $boleta->unidadIdentificador(),
            'agrupacion' => $boleta->agrupacionNombre(),
            'clasificacion_id' => $boleta->clasificacionId(),
            'clasificacion' => $boleta->clasificacionNombre(),
            'alicuota' => $boleta->alicuota(),
            'cobro_ordinario' => $boleta->cobroOrdinario(),
            'cobro_extraordinario' => $boleta->cobroExtraordinario(),
            'cobro_fondo_reserva' => $boleta->cobroFondoReserva(),
            'cobro_consumo' => $boleta->cobroConsumo(),
            'monto_uso_instalaciones' => $boleta->montoUsoInstalaciones(),
            'monto_multas' => $boleta->montoMultas(),
            'saldo_anterior' => $boleta->saldoAnterior(),
            'interes_mora' => $boleta->interesMora(),
            'total_mes' => $boleta->totalMes(),
            'total_a_pagar' => $boleta->totalAPagar(),
            'total_con_multas' => $boleta->totalConMultas(),
            'puede_pagar_solo_gasto' => $boleta->puedePagarSoloGasto(),
            'multas_obligatorias' => $boleta->multasObligatorias(),
            'multas_pagadas' => $boleta->multasPagadas(),
            'estado' => $boleta->estado()->value,
            'fecha_generacion' => $boleta->fechaGeneracion(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarPago(PagoGastoComun $pago): array
    {
        return [
            'id' => $pago->id(),
            'boleta_id' => $pago->boletaId(),
            'periodo' => $pago->periodo(),
            'periodo_nombre' => $pago->periodoNombre(),
            'unidad_principal_id' => $pago->unidadPrincipalId(),
            'unidad_identificador' => $pago->unidadIdentificador(),
            'agrupacion' => $pago->agrupacionNombre(),
            'usuario' => $pago->usuarioNombre(),
            'monto' => $pago->monto(),
            'incluye_multas' => $pago->incluyeMultas(),
            'monto_multas' => $pago->montoMultas(),
            'estado' => $pago->estado()->value,
            'response_code' => $pago->responseCode(),
            'estado_transbank' => $pago->estadoTransbank(),
            'authorization_code' => $pago->authorizationCode(),
            'payment_type_code' => $pago->paymentTypeCode(),
            'installments_number' => $pago->installmentsNumber(),
            'card_last4' => $pago->cardLast4(),
            'transaccion_en' => $pago->transaccionEn(),
            'pagado_en' => $pago->pagadoEn(),
            'creado_en' => $pago->creadoEn(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarEstadoCuenta(EstadoCuentaGastoComun $estado): array
    {
        return [
            'boletas' => array_map(fn (BoletaGastoComun $boleta): array => $this->serializarBoleta($boleta), $estado->boletas()),
            'pagos' => array_map(fn (PagoGastoComun $pago): array => $this->serializarPago($pago), $estado->pagos()),
            'multas' => [
                'total' => $estado->multasTotal(),
                'detalle' => $estado->multasDetalle(),
            ],
            'atrasos' => [
                'total' => $estado->atrasosTotal(),
                'boletas' => array_map(fn (BoletaGastoComun $boleta): array => $this->serializarBoleta($boleta), $estado->atrasos()),
            ],
            'resumen' => [
                'total_pendiente' => $estado->totalPendiente(),
                'total_pagado' => $estado->totalPagado(),
            ],
        ];
    }
}
