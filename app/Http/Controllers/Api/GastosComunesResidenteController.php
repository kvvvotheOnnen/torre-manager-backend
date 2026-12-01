<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\GastosComunes\Domain\Entities\BoletaGastoComun;
use Features\GastosComunes\Domain\UseCases\ListarBoletasResidenteUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GastosComunesResidenteController extends Controller
{
    public function __construct(
        private readonly ListarBoletasResidenteUseCase $listarBoletas,
    ) {}

    public function boletas(Request $request): JsonResponse
    {
        $proyectoId = (string) ($request->header('X-Proyecto-Id') ?? $request->input('proyecto_id'));

        $boletas = $this->listarBoletas->execute(
            (string) $request->user()->getAuthIdentifier(),
            $proyectoId,
        );

        return response()->json([
            'boletas' => array_map(
                static fn (BoletaGastoComun $boleta): array => [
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
                    'estado' => $boleta->estado()->value,
                ],
                $boletas,
            ),
        ]);
    }
}
