<?php

namespace Features\Reportes\Data\Services;

use App\Models\Paquete;
use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\Contracts\ConsultaMovimientosPaqueteriaInterface;
use Features\Reportes\Domain\Entities\MovimientoPaquete;
use Features\Reportes\Domain\Entities\PeriodoPagos;

/**
 * Movimientos de paquetería desde la tabla `paquetes`: cada paquete aporta un
 * ingreso (`fecha_recepcion`) y, si se retiró, un retiro (`fecha_retiro`).
 */
final class ConsultaMovimientosPaqueteria implements ConsultaMovimientosPaqueteriaInterface
{
    public function nombreProyecto(string $proyectoId): ?string
    {
        $nombre = Proyecto::query()->whereKey($proyectoId)->value('nombre');

        return $nombre !== null ? (string) $nombre : null;
    }

    public function movimientos(string $proyectoId, PeriodoPagos $periodo): array
    {
        $zona = $periodo->fin()->getTimezone()->getName();
        $inicio = CarbonImmutable::instance($periodo->inicio())->utc();
        $fin = CarbonImmutable::instance($periodo->fin())->utc();

        $ingresos = Paquete::query()
            ->with(['unidadPrincipal', 'residente', 'registradoPor'])
            ->where('proyecto_id', $proyectoId)
            ->where('fecha_recepcion', '>=', $inicio)
            ->where('fecha_recepcion', '<', $fin)
            ->get()
            ->map(fn (Paquete $paquete): MovimientoPaquete => $this->movimiento(
                $paquete,
                MovimientoPaquete::INGRESO,
                $paquete->fecha_recepcion->timezone($zona)->format('Y-m-d H:i'),
                $paquete->registradoPor?->nombre,
            ));

        $retiros = Paquete::query()
            ->with(['unidadPrincipal', 'residente'])
            ->where('proyecto_id', $proyectoId)
            ->where('fecha_retiro', '>=', $inicio)
            ->where('fecha_retiro', '<', $fin)
            ->get()
            ->map(fn (Paquete $paquete): MovimientoPaquete => $this->movimiento(
                $paquete,
                MovimientoPaquete::RETIRO,
                $paquete->fecha_retiro->timezone($zona)->format('Y-m-d H:i'),
                $paquete->retirado_por_nombre,
            ));

        return $ingresos
            ->concat($retiros)
            ->sortBy(fn (MovimientoPaquete $m): string => $m->fechaHora().($m->esIngreso() ? '0' : '1'))
            ->values()
            ->all();
    }

    public function pendientesAlCierre(string $proyectoId, PeriodoPagos $periodo): int
    {
        $fin = CarbonImmutable::instance($periodo->fin())->utc();

        return Paquete::query()
            ->where('proyecto_id', $proyectoId)
            ->where('fecha_recepcion', '<', $fin)
            ->where(fn ($query) => $query
                ->whereNull('fecha_retiro')
                ->orWhere('fecha_retiro', '>=', $fin))
            ->count();
    }

    private function movimiento(Paquete $paquete, string $tipo, string $fechaHora, ?string $responsable): MovimientoPaquete
    {
        return new MovimientoPaquete(
            tipo: $tipo,
            fechaHora: $fechaHora,
            unidad: (string) ($paquete->unidadPrincipal?->identificador ?? 'Sin unidad'),
            descripcion: (string) $paquete->descripcion,
            remitente: $paquete->remitente,
            residente: $paquete->residente?->nombre,
            responsable: $responsable,
        );
    }
}
