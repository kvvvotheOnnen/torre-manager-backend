<?php

namespace Features\Reportes\Data\Services;

use App\Models\Proyecto;
use App\Models\SolicitudResidente;
use App\Models\SolicitudResidentePersona;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Features\Reportes\Domain\Contracts\ConsultaMovimientosSolicitudesResidenteInterface;
use Features\Reportes\Domain\Entities\MovimientoSolicitudResidente;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Illuminate\Database\Eloquent\Builder;

/**
 * Recepciones (`created_at`) y decisiones (`decidido_at`) de solicitudes de
 * residente. Del solicitante solo se usa el nombre: el RUT, el correo y los
 * teléfonos no salen en el reporte.
 */
final class ConsultaMovimientosSolicitudesResidente implements ConsultaMovimientosSolicitudesResidenteInterface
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

        $recepciones = $this->solicitudes($proyectoId)
            ->where('created_at', '>=', $inicio)
            ->where('created_at', '<', $fin)
            ->get()
            ->map(fn (SolicitudResidente $solicitud): MovimientoSolicitudResidente => $this->movimiento(
                $solicitud,
                MovimientoSolicitudResidente::RECEPCION,
                $hora($solicitud->created_at),
            ));

        $decisiones = $this->solicitudes($proyectoId)
            ->with('decididoPor:id,nombre')
            ->whereIn('estado', ['aprobada', 'rechazada'])
            ->where('decidido_at', '>=', $inicio)
            ->where('decidido_at', '<', $fin)
            ->get()
            ->map(function (SolicitudResidente $solicitud) use ($hora): MovimientoSolicitudResidente {
                $rechazo = $solicitud->estado === 'rechazada';

                return $this->movimiento(
                    $solicitud,
                    $rechazo ? MovimientoSolicitudResidente::RECHAZO : MovimientoSolicitudResidente::APROBACION,
                    $hora($solicitud->decidido_at),
                    $solicitud->decididoPor?->nombre,
                    $rechazo ? $solicitud->motivo_rechazo : null,
                    round($solicitud->created_at->diffInMinutes($solicitud->decidido_at, true) / 60, 2),
                );
            });

        $orden = array_flip(array_keys(MovimientoSolicitudResidente::ETIQUETAS));

        return $recepciones
            ->concat($decisiones)
            ->sort(static fn (MovimientoSolicitudResidente $a, MovimientoSolicitudResidente $b): int => [$a->fechaHora(), $orden[$a->tipo()]] <=> [$b->fechaHora(), $orden[$b->tipo()]])
            ->values()
            ->all();
    }

    public function pendientesAlCierre(string $proyectoId, PeriodoPagos $periodo): int
    {
        $fin = CarbonImmutable::instance($periodo->fin())->utc();

        return SolicitudResidente::query()
            ->where('proyecto_id', $proyectoId)
            ->where('created_at', '<', $fin)
            ->where(static fn (Builder $consulta): Builder => $consulta
                ->where(static fn (Builder $sinDecidir): Builder => $sinDecidir->whereNull('decidido_at')->where('estado', 'pendiente'))
                ->orWhere('decidido_at', '>=', $fin))
            ->count();
    }

    /** @return Builder<SolicitudResidente> */
    private function solicitudes(string $proyectoId): Builder
    {
        return SolicitudResidente::query()
            ->where('proyecto_id', $proyectoId)
            ->with(['unidadPrincipal.agrupacion:id,nombre', 'personas:id,solicitud_id,nombre,es_principal'])
            ->withCount(['personas', 'mascotas']);
    }

    private function movimiento(
        SolicitudResidente $solicitud,
        string $tipo,
        string $fechaHora,
        ?string $decididoPor = null,
        ?string $detalle = null,
        ?float $horasRespuesta = null,
    ): MovimientoSolicitudResidente {
        /** @var SolicitudResidentePersona|null $principal */
        $principal = $solicitud->personas->first();
        $nombre = trim((string) $principal?->nombre);
        $unidad = $solicitud->unidadPrincipal;
        $partes = array_values(array_filter(
            [trim((string) $unidad?->agrupacion?->nombre), trim((string) $unidad?->identificador)],
            static fn (string $parte): bool => $parte !== '',
        ));

        return new MovimientoSolicitudResidente(
            tipo: $tipo,
            fechaHora: $fechaHora,
            solicitante: $nombre !== '' ? $nombre : 'Sin nombre',
            personas: (int) $solicitud->personas_count,
            mascotas: (int) $solicitud->mascotas_count,
            vinculo: (string) $solicitud->tipo_solicitud,
            origen: (string) $solicitud->origen,
            unidad: $partes === [] ? 'Unidad sin identificar' : implode(' · ', $partes),
            decididoPor: $decididoPor,
            detalle: $detalle !== null && trim($detalle) !== '' ? trim($detalle) : null,
            horasRespuesta: $horasRespuesta,
        );
    }
}
