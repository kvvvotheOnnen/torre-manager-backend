<?php

namespace Features\GastosComunes\Data\Repositories;

use App\Models\BoletaGastoComun as BoletaGastoComunModel;
use App\Models\BoletaGastoComunMulta;
use App\Models\ClasificacionUnidad;
use App\Models\ConfiguracionGastoComun as ConfiguracionGastoComunModel;
use App\Models\HistorialCambioGastoComun;
use App\Models\MultaGastoComun as MultaGastoComunModel;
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
use Features\GastosComunes\Domain\Entities\EstadoMultaGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoPagoGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoPeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\MetricasGastoComun;
use Features\GastosComunes\Domain\Entities\MultaGastoComun;
use Features\GastosComunes\Domain\Entities\PagoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoMetricaGastoComun;
use Features\GastosComunes\Domain\Entities\PuntoRecaudacionGastoComun;
use Features\GastosComunes\Domain\Entities\ResumenAlicuotas;
use Features\GastosComunes\Domain\Entities\TarifaClasificacionGastoComun;
use Features\GastosComunes\Domain\Entities\UnidadCalculoGastoComun;
use Features\GastosComunes\Domain\Entities\UnidadMulta;
use Features\GastosComunes\Domain\Exceptions\MultaGastoComunInvalidaException;
use Features\GastosComunes\Domain\Exceptions\PagoGastoComunInvalidoException;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\Pagos\Domain\Entities\ResultadoTransaccionWebpay;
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
            diaCorte: (int) ($configuracion?->dia_corte ?? 27),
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
                'dia_corte' => (int) ($datos['dia_corte'] ?? $configuracion->dia_corte ?? 27),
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

    /** @return array<string, MultaGastoComun[]> */
    public function listarMultasPendientesPorUnidad(string $proyectoId): array
    {
        $multas = MultaGastoComunModel::query()
            ->with(['unidadPrincipal.agrupacion', 'creador', 'eliminador'])
            ->where('proyecto_id', $proyectoId)
            ->where('estado', EstadoMultaGastoComun::Pendiente->value)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $agrupadas = [];

        foreach ($multas as $multa) {
            $agrupadas[(string) $multa->unidad_principal_id][] = $this->aMulta($multa);
        }

        return $agrupadas;
    }

    /** @return UnidadMulta[] */
    public function listarUnidadesParaMulta(string $proyectoId, ?string $busqueda = null): array
    {
        $consulta = UnidadPrincipal::query()
            ->with('agrupacion')
            ->whereHas('agrupacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->orderBy('identificador');

        $termino = $busqueda !== null ? trim($busqueda) : '';

        if ($termino !== '') {
            $patron = '%'.mb_strtolower($termino).'%';

            $consulta->where(function ($query) use ($patron): void {
                $query->whereRaw('LOWER(identificador) LIKE ?', [$patron])
                    ->orWhereHas('agrupacion', fn ($agrupacion) => $agrupacion
                        ->whereRaw('LOWER(nombre) LIKE ?', [$patron]));
            });
        }

        return $consulta
            ->limit(500)
            ->get()
            ->map(fn (UnidadPrincipal $unidad): UnidadMulta => new UnidadMulta(
                id: (string) $unidad->getKey(),
                identificador: (string) $unidad->identificador,
                agrupacionNombre: $unidad->agrupacion?->nombre,
            ))
            ->all();
    }

    /** @return MultaGastoComun[] */
    public function listarMultas(string $proyectoId): array
    {
        return $this->multasDelProyecto($proyectoId, incluirEliminadas: false)->all();
    }

    /** @return MultaGastoComun[] */
    public function listarHistorialMultas(string $proyectoId, int $limite = 200): array
    {
        return $this->multasDelProyecto($proyectoId, incluirEliminadas: true)
            ->take($limite)
            ->values()
            ->all();
    }

    public function obtenerMulta(string $proyectoId, string $multaId): MultaGastoComun
    {
        $multa = MultaGastoComunModel::query()
            ->with(['unidadPrincipal.agrupacion', 'creador', 'eliminador'])
            ->where('proyecto_id', $proyectoId)
            ->whereKey($multaId)
            ->first();

        if ($multa === null) {
            throw MultaGastoComunInvalidaException::becauseNoEncontrada();
        }

        return $this->aMulta($multa);
    }

    public function crearMulta(
        string $proyectoId,
        string $usuarioId,
        string $unidadPrincipalId,
        int $monto,
        string $motivo,
    ): MultaGastoComun {
        if ($monto < 100 || $monto > 10_000_000) {
            throw MultaGastoComunInvalidaException::becauseMontoFueraDeRango();
        }

        $unidad = UnidadPrincipal::query()
            ->whereKey($unidadPrincipalId)
            ->whereHas('agrupacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->first();

        if ($unidad === null) {
            throw MultaGastoComunInvalidaException::becauseUnidadNoPerteneceAlProyecto();
        }

        $multa = MultaGastoComunModel::query()->create([
            'proyecto_id' => $proyectoId,
            'unidad_principal_id' => $unidad->getKey(),
            'monto' => $monto,
            'motivo' => trim($motivo),
            'estado' => EstadoMultaGastoComun::Pendiente->value,
            'created_by' => $usuarioId,
        ]);

        $multa->load(['unidadPrincipal.agrupacion', 'creador', 'eliminador']);

        return $this->aMulta($multa);
    }

    public function eliminarMulta(string $proyectoId, string $usuarioId, string $multaId): void
    {
        $multa = MultaGastoComunModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereKey($multaId)
            ->first();

        if ($multa === null) {
            throw MultaGastoComunInvalidaException::becauseNoEncontrada();
        }

        if ($multa->estado === EstadoMultaGastoComun::Pagada->value) {
            throw MultaGastoComunInvalidaException::becauseYaPagada();
        }

        if ($multa->estado === EstadoMultaGastoComun::Eliminada->value) {
            return;
        }

        $this->assertMultaSinPagoEnCurso($proyectoId, $multaId);

        DB::transaction(function () use ($multa, $usuarioId, $multaId): void {
            $multa->update([
                'estado' => EstadoMultaGastoComun::Eliminada->value,
                'eliminada_por' => $usuarioId,
                'eliminada_at' => now(),
            ]);

            $presentaciones = BoletaGastoComunMulta::query()
                ->where('multa_id', $multaId)
                ->where('estado', 'vigente')
                ->get();

            $boletasAfectadas = [];

            foreach ($presentaciones as $presentacion) {
                $presentacion->update(['estado' => 'anulada']);
                $boletasAfectadas[(string) $presentacion->boleta_id] = true;
            }

            foreach (array_keys($boletasAfectadas) as $boletaId) {
                $this->recalcularMultasDeBoleta($boletaId);
            }
        });
    }

    /**
     * @return array{multa_ids: string[], monto: int, obligatorias: bool}
     */
    public function obtenerMultasPagablesDeBoleta(string $boletaId): array
    {
        $presentaciones = BoletaGastoComunMulta::query()
            ->where('boleta_id', $boletaId)
            ->where('estado', 'vigente')
            ->whereHas('multa', fn ($query) => $query->where('estado', EstadoMultaGastoComun::Pendiente->value))
            ->get();

        $multaIds = $presentaciones
            ->pluck('multa_id')
            ->map(static fn ($id): string => (string) $id)
            ->values()
            ->all();

        $monto = (int) $presentaciones->sum('monto');

        $obligatorias = $presentaciones->contains(
            static fn (BoletaGastoComunMulta $presentacion): bool => (int) $presentacion->orden_presentacion >= 4,
        );

        return [
            'multa_ids' => $multaIds,
            'monto' => $monto,
            'obligatorias' => $obligatorias,
        ];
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

            foreach ($boletas as $datosBoleta) {
                $multaIds = $datosBoleta['multa_ids'] ?? [];
                unset($datosBoleta['multa_ids']);

                $boleta = $modelo->boletas()->create($datosBoleta);

                if ($multaIds === []) {
                    continue;
                }

                $this->trasladarPresentacionesAnteriores($multaIds);

                foreach ($multaIds as $multaId) {
                    $multa = MultaGastoComunModel::query()
                        ->whereKey($multaId)
                        ->lockForUpdate()
                        ->first();

                    if ($multa === null
                        || $multa->estado !== EstadoMultaGastoComun::Pendiente->value) {
                        continue;
                    }

                    $orden = (int) BoletaGastoComunMulta::query()
                        ->where('multa_id', $multaId)
                        ->max('orden_presentacion') + 1;

                    BoletaGastoComunMulta::query()->create([
                        'boleta_id' => $boleta->getKey(),
                        'multa_id' => $multaId,
                        'monto' => $multa->monto,
                        'orden_presentacion' => $orden,
                        'estado' => 'vigente',
                    ]);
                }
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
            ->with(['periodo', 'unidadPrincipal.agrupacion', 'clasificacion', 'multasPresentadas.multa'])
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
            ->with(['periodo', 'unidadPrincipal.agrupacion', 'clasificacion', 'multasPresentadas.multa'])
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
        bool $incluyeMultas = false,
        int $montoMultas = 0,
        array $multaIds = [],
    ): PagoGastoComun {
        $pago = PagoGastoComunModel::query()->create([
            'boleta_id' => $boletaId,
            'proyecto_id' => $proyectoId,
            'unidad_principal_id' => BoletaGastoComunModel::query()->whereKey($boletaId)->value('unidad_principal_id'),
            'usuario_id' => $usuarioId,
            'buy_order' => $buyOrder,
            'session_id' => $sessionId,
            'monto' => $monto,
            'incluye_multas' => $incluyeMultas,
            'monto_multas' => $montoMultas,
            'multa_ids' => $multaIds === [] ? null : array_values($multaIds),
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

            if ($pago->incluye_multas && is_array($pago->multa_ids) && $pago->multa_ids !== []) {
                MultaGastoComunModel::query()
                    ->whereIn('id', $pago->multa_ids)
                    ->where('estado', EstadoMultaGastoComun::Pendiente->value)
                    ->update([
                        'estado' => EstadoMultaGastoComun::Pagada->value,
                        'pagada_at' => now(),
                    ]);

                BoletaGastoComunMulta::query()
                    ->where('boleta_id', $pago->boleta_id)
                    ->whereIn('multa_id', $pago->multa_ids)
                    ->update(['estado' => 'pagada']);
            }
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
            $multasPendientes = MultaGastoComunModel::query()
                ->where('proyecto_id', $proyectoId)
                ->where('estado', EstadoMultaGastoComun::Pendiente->value)
                ->whereIn('unidad_principal_id', $unidades)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            foreach ($multasPendientes as $multa) {
                $monto = (int) $multa->monto;
                $multasTotal += $monto;
                $multasDetalle[] = [
                    'descripcion' => (string) $multa->motivo,
                    'monto' => $monto,
                    'periodo' => $multa->created_at?->format('Y-m') ?? '',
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
        )) + $multasTotal;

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
        $puedePagarSoloGasto = true;
        $multasPagadas = false;

        if ($boleta->relationLoaded('multasPresentadas')) {
            $puedePagarSoloGasto = ! $boleta->multasPresentadas->contains(
                static fn (BoletaGastoComunMulta $presentacion): bool => $presentacion->estado === 'vigente'
                    && $presentacion->multa !== null
                    && $presentacion->multa->estado === EstadoMultaGastoComun::Pendiente->value
                    && (int) $presentacion->orden_presentacion >= 4,
            );

            $multasPagadas = $boleta->multasPresentadas->contains(
                static fn (BoletaGastoComunMulta $presentacion): bool => $presentacion->estado === 'pagada',
            );
        }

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
            puedePagarSoloGasto: $puedePagarSoloGasto,
            multasPagadas: $multasPagadas,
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
            incluyeMultas: (bool) $pago->incluye_multas,
            montoMultas: (int) $pago->monto_multas,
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

    /** @return Collection<int, MultaGastoComun> */
    private function multasDelProyecto(string $proyectoId, bool $incluirEliminadas): Collection
    {
        $consulta = MultaGastoComunModel::query()
            ->with(['unidadPrincipal.agrupacion', 'creador', 'eliminador'])
            ->where('proyecto_id', $proyectoId)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! $incluirEliminadas) {
            $consulta->where('estado', '!=', EstadoMultaGastoComun::Eliminada->value);
        }

        return $consulta
            ->get()
            ->map(fn (MultaGastoComunModel $multa): MultaGastoComun => $this->aMulta($multa));
    }

    private function aMulta(MultaGastoComunModel $multa): MultaGastoComun
    {
        return new MultaGastoComun(
            id: (string) $multa->getKey(),
            proyectoId: (string) $multa->proyecto_id,
            unidadPrincipalId: (string) $multa->unidad_principal_id,
            unidadIdentificador: (string) ($multa->unidadPrincipal?->identificador ?? ''),
            agrupacionNombre: $multa->unidadPrincipal?->agrupacion?->nombre,
            monto: (int) $multa->monto,
            motivo: (string) $multa->motivo,
            estado: EstadoMultaGastoComun::tryFrom((string) $multa->estado) ?? EstadoMultaGastoComun::Pendiente,
            creadoPorNombre: $multa->creador?->nombre,
            creadoEn: $multa->created_at?->format(DateTimeInterface::ATOM) ?? '',
            eliminadaPorNombre: $multa->eliminador?->nombre,
            eliminadaEn: $multa->eliminada_at?->format(DateTimeInterface::ATOM),
            pagadaEn: $multa->pagada_at?->format(DateTimeInterface::ATOM),
        );
    }

    /** @param  string[]  $multaIds */
    private function trasladarPresentacionesAnteriores(array $multaIds): void
    {
        $presentaciones = BoletaGastoComunMulta::query()
            ->whereIn('multa_id', $multaIds)
            ->where('estado', 'vigente')
            ->get();

        $boletasAfectadas = [];

        foreach ($presentaciones as $presentacion) {
            $boletasAfectadas[(string) $presentacion->boleta_id] = true;
            $presentacion->update(['estado' => 'trasladada']);
        }

        foreach (array_keys($boletasAfectadas) as $boletaId) {
            $this->recalcularMultasDeBoleta($boletaId);
        }
    }

    private function recalcularMultasDeBoleta(string $boletaId): void
    {
        $boleta = BoletaGastoComunModel::query()->whereKey($boletaId)->first();

        if ($boleta === null || $boleta->estado !== EstadoBoletaGastoComun::Pendiente->value) {
            return;
        }

        $presentaciones = BoletaGastoComunMulta::query()
            ->where('boleta_id', $boletaId)
            ->where('estado', 'vigente')
            ->whereHas('multa', fn ($query) => $query->where('estado', EstadoMultaGastoComun::Pendiente->value))
            ->with('multa')
            ->get();

        $detalle = $presentaciones
            ->map(static fn (BoletaGastoComunMulta $presentacion): string => (string) ($presentacion->multa?->motivo ?? 'Multa'))
            ->values()
            ->all();

        $boleta->update([
            'monto_multas' => (int) $presentaciones->sum('monto'),
            'detalle_multas' => $detalle === [] ? null : $detalle,
        ]);
    }

    private function assertMultaSinPagoEnCurso(string $proyectoId, string $multaId): void
    {
        $pagos = PagoGastoComunModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('estado', EstadoPagoGastoComun::Iniciado->value)
            ->get(['multa_ids']);

        foreach ($pagos as $pago) {
            $ids = is_array($pago->multa_ids)
                ? array_map(static fn ($id): string => (string) $id, $pago->multa_ids)
                : [];

            if (in_array($multaId, $ids, true)) {
                throw MultaGastoComunInvalidaException::becauseConPagoEnCurso();
            }
        }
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
