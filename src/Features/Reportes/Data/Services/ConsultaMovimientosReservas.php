<?php

namespace Features\Reportes\Data\Services;

use App\Models\BloqueoReserva;
use App\Models\PagoReserva;
use App\Models\Proyecto;
use App\Models\Reserva;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Features\Reportes\Domain\Contracts\ConsultaMovimientosReservasInterface;
use Features\Reportes\Domain\Entities\MovimientoReserva;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Movimientos de reservas con fecha propia: solicitud (`created_at`),
 * aprobación o rechazo (`decidido_en`), pago aprobado (`pagado_en`),
 * bloqueo (`created_at`) y desbloqueo (`desbloqueado_en`). Las cancelaciones
 * y expiraciones no guardan su hora y no se incluyen.
 */
final class ConsultaMovimientosReservas implements ConsultaMovimientosReservasInterface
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
        $hora = static fn (CarbonInterface $fecha): string => $fecha->timezone($zona)->format('Y-m-d H:i');

        $solicitudes = $this->reservas($proyectoId)
            ->where('created_at', '>=', $inicio)
            ->where('created_at', '<', $fin)
            ->get()
            ->map(fn (Reserva $reserva): MovimientoReserva => $this->deReserva(
                $reserva,
                MovimientoReserva::SOLICITUD,
                $hora($reserva->created_at),
                $reserva->usuario?->nombre ?? $reserva->nombre_responsable,
            ));

        $decisiones = $this->reservas($proyectoId)
            ->with('decididoPor')
            ->whereIn('estado', ['aprobada', 'rechazada', 'cancelada', 'expirada'])
            ->where('decidido_en', '>=', $inicio)
            ->where('decidido_en', '<', $fin)
            ->get()
            ->map(function (Reserva $reserva) use ($hora): MovimientoReserva {
                // Una reserva cancelada o expirada pudo aprobarse antes; si tiene
                // motivo de rechazo, la decisión fue un rechazo.
                $rechazo = $reserva->estado === 'rechazada' || $reserva->motivo_rechazo !== null;

                return $this->deReserva(
                    $reserva,
                    $rechazo ? MovimientoReserva::RECHAZO : MovimientoReserva::APROBACION,
                    $hora($reserva->decidido_en),
                    $reserva->decididoPor?->nombre,
                    $rechazo ? $reserva->motivo_rechazo : null,
                );
            });

        $pagos = PagoReserva::query()
            ->with(['reserva.instalacionExtra', 'reserva.unidadPrincipal', 'usuario'])
            ->where('proyecto_id', $proyectoId)
            ->where('estado', 'aprobado')
            ->where('pagado_en', '>=', $inicio)
            ->where('pagado_en', '<', $fin)
            ->get()
            ->filter(fn (PagoReserva $pago): bool => $pago->reserva !== null)
            ->map(fn (PagoReserva $pago): MovimientoReserva => $this->deReserva(
                $pago->reserva,
                MovimientoReserva::PAGO,
                $hora($pago->pagado_en),
                $pago->usuario?->nombre,
                monto: (int) $pago->monto,
            ));

        $bloqueos = $this->bloqueos($proyectoId)
            ->with('creadoPor')
            ->where('created_at', '>=', $inicio)
            ->where('created_at', '<', $fin)
            ->get()
            ->map(fn (BloqueoReserva $bloqueo): MovimientoReserva => $this->deBloqueo(
                $bloqueo,
                MovimientoReserva::BLOQUEO,
                $hora($bloqueo->created_at),
                $bloqueo->creadoPor?->nombre,
            ));

        $desbloqueos = $this->bloqueos($proyectoId)
            ->with('desbloqueadoPor')
            ->where('desbloqueado_en', '>=', $inicio)
            ->where('desbloqueado_en', '<', $fin)
            ->get()
            ->map(fn (BloqueoReserva $bloqueo): MovimientoReserva => $this->deBloqueo(
                $bloqueo,
                MovimientoReserva::DESBLOQUEO,
                $hora($bloqueo->desbloqueado_en),
                $bloqueo->desbloqueadoPor?->nombre,
            ));

        $orden = array_flip(array_keys(MovimientoReserva::ETIQUETAS));

        return Collection::make()
            ->concat($solicitudes)
            ->concat($decisiones)
            ->concat($pagos)
            ->concat($bloqueos)
            ->concat($desbloqueos)
            ->sortBy(fn (MovimientoReserva $m): string => $m->fechaHora().$orden[$m->tipo()])
            ->values()
            ->all();
    }

    /** @return Builder<Reserva> */
    private function reservas(string $proyectoId)
    {
        return Reserva::query()
            ->with(['instalacionExtra', 'unidadPrincipal', 'usuario'])
            ->where('proyecto_id', $proyectoId);
    }

    /** @return Builder<BloqueoReserva> */
    private function bloqueos(string $proyectoId)
    {
        return BloqueoReserva::query()
            ->with('instalacionExtra')
            ->where('proyecto_id', $proyectoId);
    }

    private function deReserva(
        Reserva $reserva,
        string $tipo,
        string $fechaHora,
        ?string $responsable,
        ?string $detalle = null,
        int $monto = 0,
    ): MovimientoReserva {
        return new MovimientoReserva(
            tipo: $tipo,
            fechaHora: $fechaHora,
            espacio: (string) ($reserva->instalacionExtra?->nombre ?? 'Espacio'),
            fechaReservada: (string) $reserva->fecha?->format('Y-m-d'),
            unidad: $reserva->unidadPrincipal?->identificador,
            responsable: $responsable,
            detalle: $detalle,
            monto: $monto,
        );
    }

    private function deBloqueo(
        BloqueoReserva $bloqueo,
        string $tipo,
        string $fechaHora,
        ?string $responsable,
    ): MovimientoReserva {
        return new MovimientoReserva(
            tipo: $tipo,
            fechaHora: $fechaHora,
            espacio: (string) ($bloqueo->instalacionExtra?->nombre ?? 'Espacio'),
            fechaReservada: (string) $bloqueo->fecha?->format('Y-m-d'),
            unidad: null,
            responsable: $responsable,
            detalle: $bloqueo->motivo,
        );
    }
}
