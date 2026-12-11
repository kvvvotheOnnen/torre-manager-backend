<?php

namespace Features\Reportes\Data\Services;

use App\Models\BoletaGastoComun;
use App\Models\PagoGastoComun;
use App\Models\UnidadPrincipal;
use Carbon\CarbonImmutable;
use Features\GastosComunes\Domain\Entities\EstadoBoletaGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoPagoGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoPeriodoGastoComun;
use Features\Reportes\Domain\Contracts\ConsultaHistorialGastoComunUnidadInterface;
use Features\Reportes\Domain\Entities\MovimientoGastoComunUnidad;
use Features\Reportes\Domain\Entities\PagoMovimientoGastoComun;
use Features\Reportes\Domain\Entities\ReporteHistorialGastoComunUnidad;

final class ConsultaHistorialGastoComunUnidad implements ConsultaHistorialGastoComunUnidadInterface
{
    /** Códigos de tipo de pago de Webpay. */
    private const MEDIOS = [
        'VD' => 'Débito',
        'VP' => 'Prepago',
        'VN' => 'Crédito',
        'VC' => 'Crédito en cuotas',
        'SI' => 'Crédito 3 cuotas sin interés',
        'S2' => 'Crédito 2 cuotas sin interés',
        'NC' => 'Crédito cuotas sin interés',
    ];

    public function obtener(
        string $proyectoId,
        string $unidadId,
        string $desde,
        string $hasta,
    ): ?ReporteHistorialGastoComunUnidad {
        $unidad = UnidadPrincipal::query()
            ->with('agrupacion.proyecto')
            ->whereKey($unidadId)
            ->whereHas('agrupacion', fn ($q) => $q->where('proyecto_id', $proyectoId))
            ->first();

        if ($unidad === null) {
            return null;
        }

        $zona = (string) config('reportes.zona', 'America/Santiago');

        $boletas = BoletaGastoComun::query()
            ->select('gastos_comunes_boletas.*')
            ->join('gastos_comunes_periodos', 'gastos_comunes_periodos.id', '=', 'gastos_comunes_boletas.periodo_id')
            ->where('gastos_comunes_boletas.unidad_principal_id', $unidad->getKey())
            ->where('gastos_comunes_periodos.proyecto_id', $proyectoId)
            ->where('gastos_comunes_periodos.estado', EstadoPeriodoGastoComun::Generado->value)
            ->whereBetween('gastos_comunes_periodos.periodo', [$desde, $hasta])
            ->orderBy('gastos_comunes_periodos.periodo')
            ->with([
                'periodo',
                'pagos' => fn ($q) => $q
                    ->where('estado', EstadoPagoGastoComun::Aprobado->value)
                    ->orderBy('pagado_en'),
            ])
            ->get();

        $movimientos = $boletas->map(fn (BoletaGastoComun $boleta): MovimientoGastoComunUnidad => new MovimientoGastoComunUnidad(
            periodo: (string) $boleta->periodo->periodo,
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
            pagada: $boleta->estado === EstadoBoletaGastoComun::Pagada->value,
            pagos: $boleta->pagos->map(fn (PagoGastoComun $pago): PagoMovimientoGastoComun => new PagoMovimientoGastoComun(
                fechaHora: $pago->pagado_en === null
                    ? ''
                    : CarbonImmutable::instance($pago->pagado_en)->setTimezone($zona)->format('Y-m-d H:i'),
                monto: (int) $pago->monto,
                medio: self::MEDIOS[(string) $pago->payment_type_code] ?? 'Webpay',
            ))->all(),
        ))->all();

        $agrupacion = (string) ($unidad->agrupacion?->nombre ?? '');

        return new ReporteHistorialGastoComunUnidad(
            proyectoNombre: (string) ($unidad->agrupacion?->proyecto?->nombre ?? ''),
            unidad: trim(($agrupacion !== '' ? $agrupacion.' - ' : '').$unidad->identificador),
            desde: $desde,
            hasta: $hasta,
            movimientos: $movimientos,
        );
    }
}
