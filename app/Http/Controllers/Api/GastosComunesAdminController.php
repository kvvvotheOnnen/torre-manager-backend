<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GastosComunes\CrearMultaGastoComunRequest;
use App\Http\Requests\GastosComunes\GuardarConfiguracionGastoComunRequest;
use App\Http\Requests\GastosComunes\GuardarPeriodoGastoComunRequest;
use Features\GastosComunes\Domain\Entities\CambioCampoGastoComun;
use Features\GastosComunes\Domain\Entities\CambioGastoComun;
use Features\GastosComunes\Domain\Entities\ConfiguracionGastoComun;
use Features\GastosComunes\Domain\Entities\MetricasGastoComun;
use Features\GastosComunes\Domain\Entities\MultaGastoComun;
use Features\GastosComunes\Domain\Entities\PagoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoMetricaGastoComun;
use Features\GastosComunes\Domain\Entities\PuntoRecaudacionGastoComun;
use Features\GastosComunes\Domain\Entities\TarifaClasificacionGastoComun;
use Features\GastosComunes\Domain\Entities\UnidadMulta;
use Features\GastosComunes\Domain\Exceptions\ConfiguracionGastoComunInvalidaException;
use Features\GastosComunes\Domain\Exceptions\MultaGastoComunInvalidaException;
use Features\GastosComunes\Domain\UseCases\CrearMultaGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\EliminarMultaGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\GenerarBoletasGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\GuardarConfiguracionGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\GuardarPeriodoGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\ListarHistorialGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\ListarHistorialMultasGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\ListarMultasGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\ListarPagosGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\ListarUnidadesParaMultaUseCase;
use Features\GastosComunes\Domain\UseCases\ObtenerConfiguracionGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\ObtenerMetricasGastoComunUseCase;
use Features\GastosComunes\Domain\UseCases\ObtenerPeriodoGastoComunUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GastosComunesAdminController extends Controller
{
    public function __construct(
        private readonly ObtenerConfiguracionGastoComunUseCase $obtenerConfiguracion,
        private readonly GuardarConfiguracionGastoComunUseCase $guardarConfiguracion,
        private readonly ObtenerPeriodoGastoComunUseCase $obtenerPeriodo,
        private readonly GuardarPeriodoGastoComunUseCase $guardarPeriodo,
        private readonly GenerarBoletasGastoComunUseCase $generarBoletas,
        private readonly ListarHistorialGastoComunUseCase $listarHistorial,
        private readonly ObtenerMetricasGastoComunUseCase $obtenerMetricas,
        private readonly ListarPagosGastoComunUseCase $listarPagos,
        private readonly ListarUnidadesParaMultaUseCase $listarUnidadesMulta,
        private readonly ListarMultasGastoComunUseCase $listarMultas,
        private readonly ListarHistorialMultasGastoComunUseCase $listarHistorialMultas,
        private readonly CrearMultaGastoComunUseCase $crearMulta,
        private readonly EliminarMultaGastoComunUseCase $eliminarMulta,
    ) {}

    public function configuracion(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        return response()->json([
            'configuracion' => $this->serializarConfiguracion(
                $this->obtenerConfiguracion->execute($proyectoId),
            ),
        ]);
    }

    public function guardarConfiguracion(GuardarConfiguracionGastoComunRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);
        $datos = $request->validated();

        $configuracion = $this->guardarConfiguracion->execute(
            $proyectoId,
            (string) $request->user()->getAuthIdentifier(),
            [
                'dia_generacion' => (int) $datos['dia_generacion'],
                'dia_corte' => isset($datos['dia_corte']) ? (int) $datos['dia_corte'] : null,
                'tasa_fondo_reserva' => (float) $datos['tasa_fondo_reserva'],
                'tasa_interes_mora' => (float) $datos['tasa_interes_mora'],
                'tarifa_m3_agua_caliente' => (float) $datos['tarifa_m3_agua_caliente'],
                'tarifas' => array_map(
                    static fn (array $tarifa): array => [
                        'clasificacion_id' => $tarifa['clasificacion_id'] !== null
                            ? (string) $tarifa['clasificacion_id']
                            : null,
                        'alicuota' => (float) $tarifa['alicuota'],
                    ],
                    (array) $datos['tarifas'],
                ),
            ],
        );

        return response()->json([
            'configuracion' => $this->serializarConfiguracion($configuracion),
        ]);
    }

    public function periodo(Request $request, string $periodo): JsonResponse
    {
        if (! $this->periodoValido($periodo)) {
            return response()->json(['message' => 'El período debe tener formato YYYY-MM.'], 422);
        }

        return response()->json([
            'periodo' => $this->serializarPeriodo(
                $this->obtenerPeriodo->execute($this->proyectoId($request), $periodo),
            ),
        ]);
    }

    public function guardarPeriodo(GuardarPeriodoGastoComunRequest $request, string $periodo): JsonResponse
    {
        if (! $this->periodoValido($periodo)) {
            return response()->json(['message' => 'El período debe tener formato YYYY-MM.'], 422);
        }

        try {
            $guardado = $this->guardarPeriodo->execute(
                $this->proyectoId($request),
                $periodo,
                (string) $request->user()->getAuthIdentifier(),
                $request->validated(),
            );
        } catch (ConfiguracionGastoComunInvalidaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'periodo' => $this->serializarPeriodo($guardado),
        ]);
    }

    public function generar(Request $request, string $periodo): JsonResponse
    {
        if (! $this->periodoValido($periodo)) {
            return response()->json(['message' => 'El período debe tener formato YYYY-MM.'], 422);
        }

        try {
            $generado = $this->generarBoletas->execute(
                $this->proyectoId($request),
                $periodo,
                (string) $request->user()->getAuthIdentifier(),
            );
        } catch (ConfiguracionGastoComunInvalidaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'periodo' => $this->serializarPeriodo($generado),
            'boletas_generadas' => $generado->boletasGeneradas(),
        ]);
    }

    public function metricas(Request $request): JsonResponse
    {
        $periodo = $request->query('periodo');
        $periodo = is_string($periodo) && $periodo !== '' ? $periodo : null;

        if ($periodo !== null && ! $this->periodoValido($periodo)) {
            return response()->json(['message' => 'El período debe tener formato YYYY-MM.'], 422);
        }

        $metricas = $this->obtenerMetricas->execute(
            $this->proyectoId($request),
            $periodo,
        );

        return response()->json($this->serializarMetricas($metricas));
    }

    public function pagos(Request $request): JsonResponse
    {
        $periodo = $request->query('periodo');
        $periodo = is_string($periodo) && $periodo !== '' ? $periodo : null;

        if ($periodo !== null && ! $this->periodoValido($periodo)) {
            return response()->json(['message' => 'El período debe tener formato YYYY-MM.'], 422);
        }

        $estado = $request->query('estado');
        $estado = is_string($estado) && $estado !== '' ? $estado : null;

        if ($estado !== null && ! in_array($estado, ['iniciado', 'aprobado', 'rechazado', 'cancelado'], true)) {
            return response()->json(['message' => 'El estado de pago no es válido.'], 422);
        }

        $pagos = $this->listarPagos->execute(
            $this->proyectoId($request),
            $periodo,
            $estado,
        );

        return response()->json([
            'pagos' => array_map(
                fn (PagoGastoComun $pago): array => $this->serializarPago($pago),
                $pagos,
            ),
        ]);
    }

    public function unidadesMulta(Request $request): JsonResponse
    {
        $busqueda = $request->query('busqueda');
        $busqueda = is_string($busqueda) && $busqueda !== '' ? $busqueda : null;

        $unidades = $this->listarUnidadesMulta->execute(
            $this->proyectoId($request),
            $busqueda,
        );

        return response()->json([
            'unidades' => array_map(
                fn (UnidadMulta $unidad): array => [
                    'id' => $unidad->id(),
                    'identificador' => $unidad->identificador(),
                    'agrupacion' => $unidad->agrupacionNombre(),
                    'etiqueta' => $unidad->etiqueta(),
                ],
                $unidades,
            ),
        ]);
    }

    public function multas(Request $request): JsonResponse
    {
        $multas = $this->listarMultas->execute($this->proyectoId($request));

        return response()->json([
            'multas' => array_map(
                fn (MultaGastoComun $multa): array => $this->serializarMulta($multa),
                $multas,
            ),
        ]);
    }

    public function historialMultas(Request $request): JsonResponse
    {
        $multas = $this->listarHistorialMultas->execute($this->proyectoId($request));

        return response()->json([
            'multas' => array_map(
                fn (MultaGastoComun $multa): array => $this->serializarMulta($multa),
                $multas,
            ),
        ]);
    }

    public function crearMulta(CrearMultaGastoComunRequest $request): JsonResponse
    {
        $datos = $request->validated();

        try {
            $multa = $this->crearMulta->execute(
                $this->proyectoId($request),
                (string) $request->user()->getAuthIdentifier(),
                (string) $datos['unidad_principal_id'],
                (int) $datos['monto'],
                (string) $datos['motivo'],
            );
        } catch (MultaGastoComunInvalidaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'multa' => $this->serializarMulta($multa),
        ], 201);
    }

    public function eliminarMulta(Request $request, string $multa): JsonResponse
    {
        try {
            $this->eliminarMulta->execute(
                $this->proyectoId($request),
                (string) $request->user()->getAuthIdentifier(),
                $multa,
            );
        } catch (MultaGastoComunInvalidaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['message' => 'Multa eliminada.']);
    }

    public function historial(Request $request): JsonResponse
    {
        $cambios = $this->listarHistorial->execute($this->proyectoId($request));

        return response()->json([
            'cambios' => array_map(
                static fn (CambioGastoComun $cambio): array => [
                    'id' => $cambio->id(),
                    'usuario' => $cambio->usuarioNombre(),
                    'tipo' => $cambio->tipo(),
                    'resumen' => $cambio->resumen(),
                    'creado_en' => $cambio->creadoEn(),
                    'cambios' => array_map(
                        static fn (CambioCampoGastoComun $campo): array => [
                            'campo' => $campo->campo(),
                            'etiqueta' => $campo->etiqueta(),
                            'antes' => $campo->antes(),
                            'despues' => $campo->despues(),
                            'formato' => $campo->formato(),
                        ],
                        $cambio->cambios(),
                    ),
                ],
                $cambios,
            ),
        ]);
    }

    private function proyectoId(Request $request): string
    {
        return (string) ($request->header('X-Proyecto-Id') ?? $request->input('proyecto_id'));
    }

    private function periodoValido(string $periodo): bool
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo) === 1;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarMetricas(MetricasGastoComun $metricas): array
    {
        return [
            'periodos' => array_map(
                static fn (PeriodoMetricaGastoComun $periodo): array => [
                    'periodo' => $periodo->periodo(),
                    'nombre' => $periodo->nombre(),
                ],
                $metricas->periodos(),
            ),
            'periodo_seleccionado' => $metricas->periodoSeleccionado(),
            'periodo_nombre' => $metricas->periodoNombre(),
            'metricas' => [
                'total_unidades' => $metricas->totalUnidades(),
                'unidades_pagadas' => $metricas->unidadesPagadas(),
                'porcentaje_pagado' => $metricas->porcentajePagado(),
                'monto_recaudado' => $metricas->montoRecaudado(),
                'monto_emitido' => $metricas->montoEmitido(),
                'monto_gastos_ordinarios' => $metricas->montoGastosOrdinarios(),
            ],
            'recaudacion' => array_map(
                static fn (PuntoRecaudacionGastoComun $punto): array => [
                    'periodo' => $punto->periodo(),
                    'nombre' => $punto->nombre(),
                    'monto_recaudado' => $punto->montoRecaudado(),
                    'unidades_pagadas' => $punto->unidadesPagadas(),
                    'total_unidades' => $punto->totalUnidades(),
                ],
                $metricas->recaudacion(),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarConfiguracion(ConfiguracionGastoComun $configuracion): array
    {
        return [
            'proyecto_id' => $configuracion->proyectoId(),
            'dia_generacion' => $configuracion->diaGeneracion(),
            'dia_corte' => $configuracion->diaCorte(),
            'tasa_fondo_reserva' => $configuracion->tasaFondoReserva(),
            'tasa_interes_mora' => $configuracion->tasaInteresMora(),
            'tarifa_m3_agua_caliente' => $configuracion->tarifaM3AguaCaliente(),
            'configurada' => $configuracion->configurada(),
            'tarifas' => array_map(
                static fn (TarifaClasificacionGastoComun $tarifa): array => [
                    'clasificacion_id' => $tarifa->clasificacionId(),
                    'nombre' => $tarifa->nombre(),
                    'unidades' => $tarifa->unidades(),
                    'alicuota' => $tarifa->alicuota(),
                ],
                $configuracion->tarifas(),
            ),
            'resumen_alicuotas' => [
                'total' => $configuracion->resumenAlicuotas()->total(),
                'valido' => $configuracion->resumenAlicuotas()->valido(),
            ],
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
    private function serializarMulta(MultaGastoComun $multa): array
    {
        return [
            'id' => $multa->id(),
            'proyecto_id' => $multa->proyectoId(),
            'unidad_principal_id' => $multa->unidadPrincipalId(),
            'unidad_identificador' => $multa->unidadIdentificador(),
            'agrupacion' => $multa->agrupacionNombre(),
            'monto' => $multa->monto(),
            'motivo' => $multa->motivo(),
            'estado' => $multa->estado()->value,
            'creado_por' => $multa->creadoPorNombre(),
            'creado_en' => $multa->creadoEn(),
            'eliminada_por' => $multa->eliminadaPorNombre(),
            'eliminada_en' => $multa->eliminadaEn(),
            'pagada_en' => $multa->pagadaEn(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarPeriodo(PeriodoGastoComun $periodo): array
    {
        return [
            'id' => $periodo->id(),
            'proyecto_id' => $periodo->proyectoId(),
            'periodo' => $periodo->periodo(),
            'periodo_nombre' => $periodo->periodoNombre(),
            'total_gastos_ordinarios' => $periodo->totalGastosOrdinarios(),
            'total_gastos_extraordinarios' => $periodo->totalGastosExtraordinarios(),
            'tasa_fondo_reserva' => $periodo->tasaFondoReserva(),
            'tasa_interes_mora' => $periodo->tasaInteresMora(),
            'tarifa_m3_agua_caliente' => $periodo->tarifaM3AguaCaliente(),
            'estado' => $periodo->estado()->value,
            'generado_en' => $periodo->generadoEn(),
            'generado_por' => $periodo->generadoPor(),
            'boletas_generadas' => $periodo->boletasGeneradas(),
            'existe' => $periodo->existe(),
        ];
    }
}
