<?php

namespace Features\GastosComunes\Data\Repositories;

use App\Models\BoletaGastoComun as BoletaGastoComunModel;
use App\Models\ClasificacionUnidad;
use App\Models\ConfiguracionGastoComun as ConfiguracionGastoComunModel;
use App\Models\HistorialCambioGastoComun;
use App\Models\PagoGastoComun as PagoGastoComunModel;
use App\Models\PeriodoGastoComun as PeriodoGastoComunModel;
use App\Models\TarifaGastoComunClasificacion;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use DateTimeInterface;
use Features\GastosComunes\Domain\Entities\BoletaGastoComun;
use Features\GastosComunes\Domain\Entities\CambioCampoGastoComun;
use Features\GastosComunes\Domain\Entities\CambioGastoComun;
use Features\GastosComunes\Domain\Entities\ConfiguracionGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoBoletaGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoCuentaGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoPagoGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoPeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\MetricasGastoComun;
use Features\GastosComunes\Domain\Entities\PagoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoMetricaGastoComun;
use Features\GastosComunes\Domain\Entities\PuntoRecaudacionGastoComun;
use Features\GastosComunes\Domain\Entities\ResultadoTransaccionWebpay;
use Features\GastosComunes\Domain\Entities\ResumenAlicuotas;
use Features\GastosComunes\Domain\Entities\TarifaClasificacionGastoComun;
use Features\GastosComunes\Domain\Entities\UnidadCalculoGastoComun;
use Features\GastosComunes\Domain\Exceptions\PagoGastoComunInvalidoException;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class GastosComunesRepository implements GastosComunesRepositoryInterface
{
    public function obtenerConfiguracion(string $proyectoId): ConfiguracionGastoComun
    {
        $configuracion = ConfiguracionGastoComunModel::query()
            ->where('proyecto_id', $proyectoId)
            ->first();

        $tarifasModelo = $configuracion?->tarifas()->get() ?? collect();
        $conteos = $this->conteosUnidades($proyectoId);

        $clasificaciones = ClasificacionUnidad::query()
            ->where('proyecto_id', $proyectoId)
            ->orderBy('nombre')
            ->get();

        $tarifas = [];

        foreach ($clasificaciones as $clasificacion) {
            $tarifas[] = new TarifaClasificacionGastoComun(
                clasificacionId: (string) $clasificacion->getKey(),
                nombre: (string) $clasificacion->nombre,
                unidades: $conteos[(string) $clasificacion->getKey()] ?? 0,
                alicuota: $this->alicuotaDe($tarifasModelo, (string) $clasificacion->getKey()),
            );
        }

        $tarifas[] = new TarifaClasificacionGastoComun(
            clasificacionId: null,
            nombre: 'Estándar',
            unidades: $conteos['estandar'] ?? 0,
            alicuota: $this->alicuotaDe($tarifasModelo, null),
        );

        $total = 0.0;

        foreach ($tarifas as $tarifa) {
            $total += $tarifa->alicuota() * $tarifa->unidades();
        }

        return new ConfiguracionGastoComun(
            proyectoId: $proyectoId,
            diaGeneracion: (int) ($configuracion?->dia_generacion ?? 1),
            tasaFondoReserva: (float) ($configuracion?->tasa_fondo_reserva ?? 0),
            tasaInteresMora: (float) ($configuracion?->tasa_interes_mora ?? 0),
            tarifaM3AguaCaliente: (float) ($configuracion?->tarifa_m3_agua_caliente ?? 0),
            tarifas: $tarifas,
            resumenAlicuotas: new ResumenAlicuotas($total, abs($total - 1.0) <= 0.000001),
            configurada: $configuracion !== null,
        );
    }

    public function guardarConfiguracion(string $proyectoId, string $usuarioId, array $datos): ConfiguracionGastoComun
    {
        DB::transaction(function () use ($proyectoId, $usuarioId, $datos): void {
            $configuracion = ConfiguracionGastoComunModel::query()->firstOrNew([
                'proyecto_id' => $proyectoId,
            ]);

            if (! $configuracion->exists) {
                $configuracion->created_by = $usuarioId;
            }

            $configuracion->fill([
                'dia_generacion' => (int) $datos['dia_generacion'],
                'tasa_fondo_reserva' => $datos['tasa_fondo_reserva'],
                'tasa_interes_mora' => $datos['tasa_interes_mora'],
                'tarifa_m3_agua_caliente' => $datos['tarifa_m3_agua_caliente'],
                'updated_by' => $usuarioId,
            ]);
            $configuracion->save();

            TarifaGastoComunClasificacion::query()
                ->where('configuracion_id', $configuracion->getKey())
                ->delete();

            foreach ($datos['tarifas'] as $tarifa) {
                TarifaGastoComunClasificacion::query()->create([
                    'configuracion_id' => $configuracion->getKey(),
                    'clasificacion_id' => $tarifa['clasificacion_id'],
                    'alicuota' => $tarifa['alicuota'],
                ]);
            }
        });

        return $this->obtenerConfiguracion($proyectoId);
    }

    public function obtenerPeriodo(string $proyectoId, string $periodo): PeriodoGastoComun
    {
        $configuracion = $this->obtenerConfiguracion($proyectoId);

        $modelo = PeriodoGastoComunModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('periodo', $periodo)
            ->withCount('boletas')
            ->first();

        if ($modelo === null) {
            return new PeriodoGastoComun(
                id: null,
                proyectoId: $proyectoId,
                periodo: $periodo,
                periodoNombre: $this->periodoNombre($periodo),
                totalGastosOrdinarios: 0,
                totalGastosExtraordinarios: 0,
                tasaFondoReserva: $configuracion->tasaFondoReserva(),
                tasaInteresMora: $configuracion->tasaInteresMora(),
                tarifaM3AguaCaliente: $configuracion->tarifaM3AguaCaliente(),
                estado: EstadoPeriodoGastoComun::Borrador,
                generadoEn: null,
                generadoPor: null,
                boletasGeneradas: 0,
                existe: false,
            );
        }

        return new PeriodoGastoComun(
            id: (string) $modelo->getKey(),
            proyectoId: $proyectoId,
            periodo: (string) $modelo->periodo,
            periodoNombre: $this->periodoNombre((string) $modelo->periodo),
            totalGastosOrdinarios: (int) $modelo->total_gastos_ordinarios,
            totalGastosExtraordinarios: (int) $modelo->total_gastos_extraordinarios,
            tasaFondoReserva: (float) $modelo->tasa_fondo_reserva,
            tasaInteresMora: (float) $modelo->tasa_interes_mora,
            tarifaM3AguaCaliente: (float) $modelo->tarifa_m3_agua_caliente,
            estado: EstadoPeriodoGastoComun::tryFrom((string) $modelo->estado) ?? EstadoPeriodoGastoComun::Borrador,
            generadoEn: $modelo->generado_at?->format(DateTimeInterface::ATOM),
            generadoPor: $modelo->generado_por !== null ? (string) $modelo->generado_por : null,
            boletasGeneradas: (int) ($modelo->boletas_count ?? 0),
            existe: true,
        );
    }

    public function guardarPeriodo(string $proyectoId, string $periodo, string $usuarioId, array $datos): PeriodoGastoComun
    {
        $configuracion = $this->obtenerConfiguracion($proyectoId);

        $modelo = PeriodoGastoComunModel::query()->firstOrNew([
            'proyecto_id' => $proyectoId,
            'periodo' => $periodo,
        ]);

        $modelo->fill([
            'total_gastos_ordinarios' => (int) $datos['total_gastos_ordinarios'],
            'total_gastos_extraordinarios' => (int) $datos['total_gastos_extraordinarios'],
            'tasa_fondo_reserva' => $configuracion->tasaFondoReserva(),
            'tasa_interes_mora' => $configuracion->tasaInteresMora(),
            'tarifa_m3_agua_caliente' => $configuracion->tarifaM3AguaCaliente(),
            'estado' => EstadoPeriodoGastoComun::Borrador->value,
        ]);
        $modelo->save();

        return $this->obtenerPeriodo($proyectoId, $periodo);
    }

    public function listarUnidadesParaGeneracion(string $proyectoId): array
    {
        $tarifas = $this->mapaTarifas($proyectoId);

        $unidades = UnidadPrincipal::query()
            ->with(['agrupacion', 'clasificacion'])
            ->whereHas('agrupacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->orderBy('identificador')
            ->get();

        return $unidades->map(function (UnidadPrincipal $unidad) use ($tarifas): UnidadCalculoGastoComun {
            $clave = $unidad->clasificacion_id === null ? 'estandar' : (string) $unidad->clasificacion_id;

            return new UnidadCalculoGastoComun(
                unidadPrincipalId: (string) $unidad->getKey(),
                identificador: (string) $unidad->identificador,
                agrupacionNombre: $unidad->agrupacion?->nombre,
                clasificacionId: $unidad->clasificacion_id !== null ? (string) $unidad->clasificacion_id : null,
                clasificacionNombre: $unidad->clasificacion?->nombre ?? 'Estándar',
                alicuota: $tarifas[$clave] ?? 0.0,
            );
        })->all();
    }

    public function generarBoletas(
        string $proyectoId,
        string $periodo,
        array $boletas,
        ?string $usuarioId,
        array $tasas,
    ): PeriodoGastoComun {
        DB::transaction(function () use ($proyectoId, $periodo, $boletas, $usuarioId, $tasas): void {
            $modelo = PeriodoGastoComunModel::query()
                ->where('proyecto_id', $proyectoId)
                ->where('periodo', $periodo)
                ->lockForUpdate()
                ->first();

            if ($modelo === null) {
                throw new RuntimeException('El período no existe.');
            }

            foreach ($boletas as $boleta) {
                $modelo->boletas()->create($boleta);
            }

            $modelo->update([
                'tasa_fondo_reserva' => $tasas['tasa_fondo_reserva'],
                'tasa_interes_mora' => $tasas['tasa_interes_mora'],
                'tarifa_m3_agua_caliente' => $tasas['tarifa_m3_agua_caliente'],
                'estado' => EstadoPeriodoGastoComun::Generado->value,
                'generado_at' => now(),
                'generado_por' => $usuarioId,
            ]);
        });

        return $this->obtenerPeriodo($proyectoId, $periodo);
    }

    public function listarHistorial(string $proyectoId, int $limite = 100): array
    {
        return HistorialCambioGastoComun::query()
            ->with('usuario')
            ->where('proyecto_id', $proyectoId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limite)
            ->get()
            ->map(fn (HistorialCambioGastoComun $cambio): CambioGastoComun => new CambioGastoComun(
                id: (string) $cambio->getKey(),
                usuarioNombre: $cambio->usuario?->nombre,
                tipo: (string) $cambio->tipo,
                resumen: (string) $cambio->resumen,
                creadoEn: $cambio->created_at?->format(DateTimeInterface::ATOM) ?? '',
                cambios: $this->cambiosDe($cambio),
            ))
            ->all();
    }

    public function listarBoletasDeUsuario(string $usuarioId, string $proyectoId): array
    {
        $unidades = UnidadUsuario::query()
            ->where('usuario_id', $usuarioId)
            ->where('es_actual', true)
            ->whereHas('unidadPrincipal.agrupacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->pluck('unidad_principal_id')
            ->unique()
            ->values()
            ->all();

        if ($unidades === []) {
            return [];
        }

        return BoletaGastoComunModel::query()
            ->with(['periodo', 'unidadPrincipal.agrupacion', 'clasificacion'])
            ->whereIn('unidad_principal_id', $unidades)
            ->whereHas('periodo', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->orderByDesc('periodo_id')
            ->orderBy('unidad_principal_id')
            ->get()
            ->map(fn (BoletaGastoComunModel $boleta): BoletaGastoComun => $this->aBoleta($boleta))
            ->all();
    }

    public function obtenerMetricas(
        string $proyectoId,
        ?string $periodo = null,
        int $limiteSerie = 6,
    ): MetricasGastoComun {
        $periodosModelo = PeriodoGastoComunModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereHas('boletas')
            ->orderByDesc('periodo')
            ->get(['periodo']);

        $periodos = $periodosModelo
            ->map(fn (PeriodoGastoComunModel $modelo): PeriodoMetricaGastoComun => new PeriodoMetricaGastoComun(
                periodo: (string) $modelo->periodo,
                nombre: $this->periodoNombre((string) $modelo->periodo),
            ))
            ->all();

        $seleccionado = $periodo !== null
            ? $periodosModelo->firstWhere('periodo', $periodo)?->periodo
            : null;
        $seleccionado ??= $periodosModelo->first()?->periodo;

        $datos = $this->datosMetricasPeriodo($proyectoId, $seleccionado);

        $recaudacion = [];

        foreach ($periodosModelo->take($limiteSerie)->reverse() as $modelo) {
            $punto = $this->datosMetricasPeriodo($proyectoId, (string) $modelo->periodo);
            $recaudacion[] = new PuntoRecaudacionGastoComun(
                periodo: (string) $modelo->periodo,
                nombre: $this->periodoNombre((string) $modelo->periodo),
                montoRecaudado: $punto['monto_recaudado'],
                unidadesPagadas: $punto['unidades_pagadas'],
                totalUnidades: $punto['total_unidades'],
            );
        }

        return new MetricasGastoComun(
            periodoSeleccionado: $seleccionado,
            periodoNombre: $seleccionado !== null ? $this->periodoNombre($seleccionado) : null,
            totalUnidades: $datos['total_unidades'],
            unidadesPagadas: $datos['unidades_pagadas'],
            porcentajePagado: $datos['porcentaje_pagado'],
            montoRecaudado: $datos['monto_recaudado'],
            montoEmitido: $datos['monto_emitido'],
            montoGastosOrdinarios: $datos['monto_gastos_ordinarios'],
            periodos: $periodos,
            recaudacion: $recaudacion,
        );
    }

    /**
     * @return array{total_unidades: int, unidades_pagadas: int, porcentaje_pagado: float, monto_recaudado: int, monto_emitido: int, monto_gastos_ordinarios: int}
     */
    private function datosMetricasPeriodo(string $proyectoId, ?string $periodo): array
    {
        if ($periodo === null) {
            $totalUnidades = UnidadPrincipal::query()
                ->whereHas('agrupacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
                ->count();

            return [
                'total_unidades' => $totalUnidades,
                'unidades_pagadas' => 0,
                'porcentaje_pagado' => 0.0,
                'monto_recaudado' => 0,
                'monto_emitido' => 0,
                'monto_gastos_ordinarios' => 0,
            ];
        }

        $boletas = BoletaGastoComunModel::query()
            ->whereHas('periodo', fn ($query) => $query
                ->where('proyecto_id', $proyectoId)
                ->where('periodo', $periodo))
            ->get(['estado', 'total_a_pagar']);

        $totalUnidades = $boletas->count();
        $pagadas = $boletas->where('estado', EstadoBoletaGastoComun::Pagada->value);
        $unidadesPagadas = $pagadas->count();
        $montoRecaudado = (int) $pagadas->sum('total_a_pagar');
        $montoEmitido = (int) $boletas->sum('total_a_pagar');
        $montoGastosOrdinarios = (int) (PeriodoGastoComunModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('periodo', $periodo)
            ->value('total_gastos_ordinarios') ?? 0);
        $porcentaje = $totalUnidades > 0
            ? round($unidadesPagadas / $totalUnidades * 100, 2)
            : 0.0;

        return [
            'total_unidades' => $totalUnidades,
            'unidades_pagadas' => $unidadesPagadas,
            'porcentaje_pagado' => $porcentaje,
            'monto_recaudado' => $montoRecaudado,
            'monto_emitido' => $montoEmitido,
            'monto_gastos_ordinarios' => $montoGastosOrdinarios,
        ];
    }

    public function obtenerBoletaPagable(
        string $boletaId,
        string $proyectoId,
        string $usuarioId,
    ): BoletaGastoComun {
        $modelo = BoletaGastoComunModel::query()
            ->with(['periodo', 'unidadPrincipal.agrupacion', 'clasificacion'])
            ->whereKey($boletaId)
            ->where('estado', EstadoBoletaGastoComun::Pendiente->value)
            ->whereHas('periodo', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->whereHas('unidadPrincipal.vinculos', fn ($query) => $query
                ->where('usuario_id', $usuarioId)
                ->where('es_actual', true))
            ->whereDoesntHave('pagos', fn ($query) => $query
                ->where('estado', EstadoPagoGastoComun::Aprobado->value))
            ->first();

        if ($modelo === null) {
            throw PagoGastoComunInvalidoException::becauseBoletaNoEncontrada();
        }

        return $this->aBoleta($modelo);
    }

    public function crearPagoIniciado(
        string $boletaId,
        string $proyectoId,
        string $usuarioId,
        string $buyOrder,
        string $sessionId,
        int $monto,
    ): PagoGastoComun {
        $pago = PagoGastoComunModel::query()->create([
            'boleta_id' => $boletaId,
            'proyecto_id' => $proyectoId,
            'unidad_principal_id' => BoletaGastoComunModel::query()->whereKey($boletaId)->value('unidad_principal_id'),
            'usuario_id' => $usuarioId,
            'buy_order' => $buyOrder,
            'session_id' => $sessionId,
            'monto' => $monto,
            'estado' => EstadoPagoGastoComun::Iniciado->value,
        ]);

        return $this->aPago($pago->load(['boleta.periodo', 'boleta.unidadPrincipal.agrupacion', 'usuario']));
    }

    public function actualizarPagoToken(string $pagoId, string $token, string $urlWebpay): void
    {
        PagoGastoComunModel::query()
            ->whereKey($pagoId)
            ->update([
                'token_ws' => $token,
                'url_webpay' => $urlWebpay,
            ]);
    }

    public function obtenerPagoPorToken(string $token): ?PagoGastoComun
    {
        $pago = PagoGastoComunModel::query()
            ->with(['boleta.periodo', 'boleta.unidadPrincipal.agrupacion', 'usuario'])
            ->where('token_ws', $token)
            ->first();

        return $pago !== null ? $this->aPago($pago) : null;
    }

    public function obtenerUrlWebpayPorToken(string $token): ?string
    {
        $url = PagoGastoComunModel::query()
            ->where('token_ws', $token)
            ->value('url_webpay');

        return $url !== null ? (string) $url : null;
    }

    public function marcarPagoAprobado(
        string $pagoId,
        ResultadoTransaccionWebpay $resultado,
    ): PagoGastoComun {
        DB::transaction(function () use ($pagoId, $resultado): void {
            $pago = PagoGastoComunModel::query()->whereKey($pagoId)->lockForUpdate()->first();

            if ($pago === null) {
                throw PagoGastoComunInvalidoException::becausePagoNoEncontrado();
            }

            if ($pago->estado === EstadoPagoGastoComun::Aprobado->value) {
                return;
            }

            $pago->fill([
                'estado' => EstadoPagoGastoComun::Aprobado->value,
                'response_code' => $resultado->responseCode(),
                'estado_transbank' => $resultado->estadoTransbank(),
                'authorization_code' => $resultado->authorizationCode(),
                'payment_type_code' => $resultado->paymentTypeCode(),
                'installments_number' => $resultado->installmentsNumber(),
                'card_last4' => $resultado->cardLast4(),
                'vci' => $resultado->vci(),
                'transaccion_en' => $resultado->transaccionEn(),
                'pagado_en' => now(),
                'payload' => $resultado->payload(),
            ]);
            $pago->save();

            BoletaGastoComunModel::query()
                ->whereKey($pago->boleta_id)
                ->update(['estado' => EstadoBoletaGastoComun::Pagada->value]);
        });

        $pago = PagoGastoComunModel::query()
            ->with(['boleta.periodo', 'boleta.unidadPrincipal.agrupacion', 'usuario'])
            ->findOrFail($pagoId);

        return $this->aPago($pago);
    }

    public function marcarPagoFallido(
        string $pagoId,
        EstadoPagoGastoComun $estado,
        ?ResultadoTransaccionWebpay $resultado = null,
    ): PagoGastoComun {
        $pago = PagoGastoComunModel::query()->findOrFail($pagoId);

        $pago->fill([
            'estado' => $estado->value,
            'response_code' => $resultado?->responseCode(),
            'estado_transbank' => $resultado?->estadoTransbank(),
            'authorization_code' => $resultado?->authorizationCode(),
            'payment_type_code' => $resultado?->paymentTypeCode(),
            'installments_number' => $resultado?->installmentsNumber(),
            'card_last4' => $resultado?->cardLast4(),
            'vci' => $resultado?->vci(),
            'transaccion_en' => $resultado?->transaccionEn(),
            'payload' => $resultado?->payload(),
        ]);
        $pago->save();

        return $this->aPago($pago->load(['boleta.periodo', 'boleta.unidadPrincipal.agrupacion', 'usuario']));
    }

    public function listarPagosAdmin(
        string $proyectoId,
        ?string $periodo = null,
        ?string $estado = null,
    ): array {
        $consulta = PagoGastoComunModel::query()
            ->with(['boleta.periodo', 'boleta.unidadPrincipal.agrupacion', 'usuario'])
            ->where('proyecto_id', $proyectoId)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($periodo !== null && $periodo !== '') {
            $consulta->whereHas('boleta.periodo', fn ($query) => $query->where('periodo', $periodo));
        }

        if ($estado !== null && $estado !== '') {
            $consulta->where('estado', $estado);
        }

        return $consulta
            ->limit(200)
            ->get()
            ->map(fn (PagoGastoComunModel $pago): PagoGastoComun => $this->aPago($pago))
            ->all();
    }

    public function listarPagosResidente(string $usuarioId, string $proyectoId): array
    {
        $unidades = $this->unidadesDeUsuario($usuarioId, $proyectoId);

        if ($unidades === []) {
            return [];
        }

        return PagoGastoComunModel::query()
            ->with(['boleta.periodo', 'boleta.unidadPrincipal.agrupacion', 'usuario'])
            ->where('proyecto_id', $proyectoId)
            ->whereIn('unidad_principal_id', $unidades)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (PagoGastoComunModel $pago): PagoGastoComun => $this->aPago($pago))
            ->all();
    }

    public function obtenerEstadoCuenta(string $usuarioId, string $proyectoId): EstadoCuentaGastoComun
    {
        $boletas = $this->listarBoletasDeUsuario($usuarioId, $proyectoId);
        $pagos = $this->listarPagosResidente($usuarioId, $proyectoId);
        $unidades = $this->unidadesDeUsuario($usuarioId, $proyectoId);

        $ultimoPeriodo = PeriodoGastoComunModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereHas('boletas')
            ->max('periodo');

        $multasTotal = 0;
        $multasDetalle = [];

        if ($unidades !== []) {
            $boletasConMulta = BoletaGastoComunModel::query()
                ->with(['periodo'])
                ->whereIn('unidad_principal_id', $unidades)
                ->where('monto_multas', '>', 0)
                ->get();

            foreach ($boletasConMulta as $boleta) {
                $monto = (int) $boleta->monto_multas;
                $multasTotal += $monto;
                $detalles = is_array($boleta->detalle_multas)
                    ? implode(', ', array_map('strval', $boleta->detalle_multas))
                    : 'Multa registrada';

                $multasDetalle[] = [
                    'descripcion' => $detalles !== '' ? $detalles : 'Multa registrada',
                    'monto' => $monto,
                    'periodo' => (string) $boleta->periodo?->periodo,
                ];
            }
        }

        $atrasos = [];

        if ($ultimoPeriodo !== null) {
            $atrasos = array_values(array_filter(
                $boletas,
                static fn (BoletaGastoComun $boleta): bool => $boleta->estado() === EstadoBoletaGastoComun::Pendiente
                    && $boleta->periodo() < $ultimoPeriodo,
            ));
        }

        $atrasosTotal = array_sum(array_map(
            static fn (BoletaGastoComun $boleta): int => $boleta->totalAPagar(),
            $atrasos,
        ));

        $totalPendiente = array_sum(array_map(
            static fn (BoletaGastoComun $boleta): int => $boleta->estado() === EstadoBoletaGastoComun::Pendiente
                ? $boleta->totalAPagar()
                : 0,
            $boletas,
        ));

        $totalPagado = array_sum(array_map(
            static fn (PagoGastoComun $pago): int => $pago->estado() === EstadoPagoGastoComun::Aprobado
                ? $pago->monto()
                : 0,
            $pagos,
        ));

        return new EstadoCuentaGastoComun(
            boletas: $boletas,
            pagos: $pagos,
            multasTotal: $multasTotal,
            multasDetalle: $multasDetalle,
            atrasos: $atrasos,
            atrasosTotal: $atrasosTotal,
            totalPendiente: $totalPendiente,
            totalPagado: $totalPagado,
        );
    }

    public function registrarCambio(
        string $proyectoId,
        ?string $usuarioId,
        string $tipo,
        string $resumen,
        array $datos,
    ): void {
        HistorialCambioGastoComun::query()->create([
            'proyecto_id' => $proyectoId,
            'usuario_id' => $usuarioId,
            'tipo' => $tipo,
            'resumen' => $resumen,
            'datos' => $datos,
        ]);
    }

    /** @return CambioCampoGastoComun[] */
    private function cambiosDe(HistorialCambioGastoComun $cambio): array
    {
        $items = $cambio->datos['cambios'] ?? null;

        if (! is_array($items)) {
            return [];
        }

        $cambios = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $cambios[] = new CambioCampoGastoComun(
                campo: (string) ($item['campo'] ?? ''),
                etiqueta: (string) ($item['etiqueta'] ?? ''),
                antes: $item['antes'] ?? null,
                despues: $item['despues'] ?? null,
                formato: (string) ($item['formato'] ?? 'texto'),
            );
        }

        return $cambios;
    }

    private function aBoleta(BoletaGastoComunModel $boleta): BoletaGastoComun
    {
        return new BoletaGastoComun(
            id: (string) $boleta->getKey(),
            periodo: (string) $boleta->periodo?->periodo,
            periodoNombre: $this->periodoNombre((string) $boleta->periodo?->periodo),
            unidadPrincipalId: (string) $boleta->unidad_principal_id,
            unidadIdentificador: (string) $boleta->unidadPrincipal?->identificador,
            agrupacionNombre: $boleta->unidadPrincipal?->agrupacion?->nombre,
            clasificacionId: $boleta->clasificacion_id !== null ? (string) $boleta->clasificacion_id : null,
            clasificacionNombre: (string) ($boleta->clasificacion_nombre ?? 'Estándar'),
            alicuota: (float) $boleta->alicuota,
            cobroOrdinario: (int) $boleta->cobro_ordinario,
            cobroExtraordinario: (int) $boleta->cobro_extraordinario,
            cobroFondoReserva: (int) $boleta->cobro_fondo_reserva,
            cobroConsumo: (int) $boleta->cobro_consumo,
            montoUsoInstalaciones: (int) $boleta->monto_uso_instalaciones,
            montoMultas: (int) $boleta->monto_multas,
            saldoAnterior: (int) $boleta->saldo_anterior,
            interesMora: (int) $boleta->interes_mora,
            totalMes: (int) $boleta->total_mes,
            totalAPagar: (int) $boleta->total_a_pagar,
            estado: EstadoBoletaGastoComun::tryFrom((string) $boleta->estado) ?? EstadoBoletaGastoComun::Pendiente,
            fechaGeneracion: $boleta->periodo?->generado_at?->toDateString()
                ?? $boleta->created_at?->toDateString(),
        );
    }

    private function aPago(PagoGastoComunModel $pago): PagoGastoComun
    {
        $boleta = $pago->boleta;
        $unidad = $boleta?->unidadPrincipal;

        return new PagoGastoComun(
            id: (string) $pago->getKey(),
            boletaId: (string) $pago->boleta_id,
            periodo: (string) $boleta?->periodo?->periodo,
            periodoNombre: $this->periodoNombre((string) $boleta?->periodo?->periodo),
            unidadPrincipalId: (string) $pago->unidad_principal_id,
            unidadIdentificador: (string) ($unidad?->identificador ?? ''),
            agrupacionNombre: $unidad?->agrupacion?->nombre,
            usuarioId: $pago->usuario_id !== null ? (string) $pago->usuario_id : null,
            usuarioNombre: $pago->usuario?->nombre,
            monto: (int) $pago->monto,
            estado: EstadoPagoGastoComun::tryFrom((string) $pago->estado) ?? EstadoPagoGastoComun::Iniciado,
            responseCode: $pago->response_code !== null ? (int) $pago->response_code : null,
            estadoTransbank: $pago->estado_transbank,
            authorizationCode: $pago->authorization_code,
            paymentTypeCode: $pago->payment_type_code,
            installmentsNumber: $pago->installments_number !== null ? (int) $pago->installments_number : null,
            cardLast4: $pago->card_last4,
            vci: $pago->vci,
            transaccionEn: $pago->transaccion_en?->format(DateTimeInterface::ATOM),
            pagadoEn: $pago->pagado_en?->format(DateTimeInterface::ATOM),
            creadoEn: $pago->created_at?->format(DateTimeInterface::ATOM) ?? '',
        );
    }

    /** @return string[] */
    private function unidadesDeUsuario(string $usuarioId, string $proyectoId): array
    {
        return UnidadUsuario::query()
            ->where('usuario_id', $usuarioId)
            ->where('es_actual', true)
            ->whereHas('unidadPrincipal.agrupacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->pluck('unidad_principal_id')
            ->map(static fn ($id): string => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    /** @return array<string, int> */
    private function conteosUnidades(string $proyectoId): array
    {
        $filas = UnidadPrincipal::query()
            ->whereHas('agrupacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->selectRaw('clasificacion_id, COUNT(*) as total')
            ->groupBy('clasificacion_id')
            ->get();

        $conteos = [];

        foreach ($filas as $fila) {
            $clave = $fila->clasificacion_id === null ? 'estandar' : (string) $fila->clasificacion_id;
            $conteos[$clave] = (int) $fila->total;
        }

        return $conteos;
    }

    /** @param Collection<int, TarifaGastoComunClasificacion> $tarifas */
    private function alicuotaDe(Collection $tarifas, ?string $clasificacionId): float
    {
        foreach ($tarifas as $tarifa) {
            $esEstandar = $tarifa->clasificacion_id === null;

            if ($clasificacionId === null && $esEstandar) {
                return (float) $tarifa->alicuota;
            }

            if ($clasificacionId !== null && ! $esEstandar
                && (string) $tarifa->clasificacion_id === $clasificacionId) {
                return (float) $tarifa->alicuota;
            }
        }

        return 0.0;
    }

    /** @return array<string, float> */
    private function mapaTarifas(string $proyectoId): array
    {
        $configuracion = ConfiguracionGastoComunModel::query()
            ->where('proyecto_id', $proyectoId)
            ->with('tarifas')
            ->first();

        if ($configuracion === null) {
            return [];
        }

        $mapa = [];

        foreach ($configuracion->tarifas as $tarifa) {
            $clave = $tarifa->clasificacion_id === null ? 'estandar' : (string) $tarifa->clasificacion_id;
            $mapa[$clave] = (float) $tarifa->alicuota;
        }

        return $mapa;
    }

    private function periodoNombre(string $periodo): string
    {
        $meses = [
            1 => 'enero',
            2 => 'febrero',
            3 => 'marzo',
            4 => 'abril',
            5 => 'mayo',
            6 => 'junio',
            7 => 'julio',
            8 => 'agosto',
            9 => 'septiembre',
            10 => 'octubre',
            11 => 'noviembre',
            12 => 'diciembre',
        ];

        [$anio, $mes] = array_pad(explode('-', $periodo), 2, '1');

        return ($meses[(int) $mes] ?? 'mes').' '.$anio;
    }
}
