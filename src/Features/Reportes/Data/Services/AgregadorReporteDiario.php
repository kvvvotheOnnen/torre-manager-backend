<?php

namespace Features\Reportes\Data\Services;

use App\Models\HistorialCambioUnidadResidente;
use App\Models\MultaGastoComun;
use App\Models\PagoGastoComun;
use App\Models\Paquete;
use App\Models\Proyecto;
use App\Models\SolicitudResidente;
use App\Models\UnidadUsuario;
use App\Models\Votacion;
use App\Models\VotacionVoto;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\Contracts\AgregadorReporteDiarioInterface;
use Features\Reportes\Domain\Entities\ContenidoReporteDiario;
use RuntimeException;

final class AgregadorReporteDiario implements AgregadorReporteDiarioInterface
{
    public function generar(string $proyectoId, string $fecha): ContenidoReporteDiario
    {
        $proyecto = Proyecto::query()->find($proyectoId);

        if ($proyecto === null) {
            throw new RuntimeException('El proyecto no existe.');
        }

        $zona = (string) config('reportes.zona', 'America/Santiago');
        $inicio = CarbonImmutable::parse($fecha, $zona)->startOfDay()->utc();
        $fin = CarbonImmutable::parse($fecha, $zona)->endOfDay()->utc();

        $multas = $this->multas($proyectoId, $inicio, $fin);
        $gastos = $this->gastos($proyectoId, $inicio, $fin);
        $solicitudesCreadas = $this->solicitudesCreadas($proyectoId, $inicio, $fin);
        $solicitudesDecididas = $this->solicitudesDecididas($proyectoId, $inicio, $fin);
        $cambiosUnidad = $this->cambiosUnidad($proyectoId, $inicio, $fin);
        $paquetesRecibidos = $this->paquetesRecibidos($proyectoId, $inicio, $fin);
        $paquetesRetirados = $this->paquetesRetirados($proyectoId, $inicio, $fin);
        $votacionesIniciadas = $this->votacionesIniciadas($proyectoId, $fecha);
        $votos = $this->votos($proyectoId, $inicio, $fin);

        return new ContenidoReporteDiario(
            proyectoId: $proyectoId,
            proyectoNombre: (string) $proyecto->nombre,
            fecha: $fecha,
            resumen: [
                'multas' => count($multas),
                'monto_multas' => array_sum(array_column($multas, 'monto')),
                'pagos_gastos_comunes' => count($gastos),
                'monto_pagos_gastos_comunes' => array_sum(array_column($gastos, 'monto')),
                'solicitudes_creadas' => count($solicitudesCreadas),
                'solicitudes_decididas' => count($solicitudesDecididas),
                'cambios_unidad' => count($cambiosUnidad),
                'paquetes_recibidos' => count($paquetesRecibidos),
                'paquetes_retirados' => count($paquetesRetirados),
                'votaciones_iniciadas' => count($votacionesIniciadas),
                'votos' => count($votos),
            ],
            multas: $multas,
            gastos: $gastos,
            solicitudesCreadas: $solicitudesCreadas,
            solicitudesDecididas: $solicitudesDecididas,
            cambiosUnidad: $cambiosUnidad,
            paquetesRecibidos: $paquetesRecibidos,
            paquetesRetirados: $paquetesRetirados,
            votacionesIniciadas: $votacionesIniciadas,
            votos: $votos,
        );
    }

    /** @return array<int, array<string, mixed>> */
    private function multas(string $proyectoId, CarbonImmutable $inicio, CarbonImmutable $fin): array
    {
        return MultaGastoComun::query()
            ->with(['unidadPrincipal.agrupacion', 'creador'])
            ->where('proyecto_id', $proyectoId)
            ->whereBetween('created_at', [$inicio, $fin])
            ->orderBy('created_at')
            ->get()
            ->map(fn (MultaGastoComun $multa): array => [
                'id' => (string) $multa->getKey(),
                'unidad' => (string) ($multa->unidadPrincipal?->identificador ?? ''),
                'agrupacion' => $multa->unidadPrincipal?->agrupacion?->nombre,
                'monto' => (int) $multa->monto,
                'motivo' => (string) $multa->motivo,
                'administrador' => $multa->creador?->nombre,
                'estado' => (string) $multa->estado,
                'creado_en' => $multa->created_at?->timezone('America/Santiago')->format('Y-m-d H:i'),
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function gastos(string $proyectoId, CarbonImmutable $inicio, CarbonImmutable $fin): array
    {
        return PagoGastoComun::query()
            ->with(['boleta.periodo', 'unidadPrincipal.agrupacion'])
            ->where('proyecto_id', $proyectoId)
            ->where('estado', 'aprobado')
            ->whereBetween('pagado_en', [$inicio, $fin])
            ->orderBy('pagado_en')
            ->get()
            ->map(fn (PagoGastoComun $pago): array => [
                'id' => (string) $pago->getKey(),
                'periodo' => (string) ($pago->boleta?->periodo?->periodo ?? ''),
                'unidad' => (string) ($pago->unidadPrincipal?->identificador ?? ''),
                'agrupacion' => $pago->unidadPrincipal?->agrupacion?->nombre,
                'monto' => (int) $pago->monto,
                'incluye_multas' => (bool) $pago->incluye_multas,
                'monto_multas' => (int) $pago->monto_multas,
                'pagado_en' => $pago->pagado_en?->timezone('America/Santiago')->format('Y-m-d H:i'),
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function solicitudesCreadas(string $proyectoId, CarbonImmutable $inicio, CarbonImmutable $fin): array
    {
        return SolicitudResidente::query()
            ->with(['unidadPrincipal.agrupacion', 'personas', 'solicitadoPor'])
            ->where('proyecto_id', $proyectoId)
            ->whereBetween('created_at', [$inicio, $fin])
            ->orderBy('created_at')
            ->get()
            ->map(fn (SolicitudResidente $solicitud): array => [
                'id' => (string) $solicitud->getKey(),
                'unidad' => (string) ($solicitud->unidadPrincipal?->identificador ?? ''),
                'agrupacion' => $solicitud->unidadPrincipal?->agrupacion?->nombre,
                'tipo' => (string) $solicitud->tipo_solicitud,
                'estado' => (string) $solicitud->estado,
                'solicitante' => $solicitud->personas->firstWhere('es_principal', true)?->nombre,
                'creado_en' => $solicitud->created_at?->timezone('America/Santiago')->format('Y-m-d H:i'),
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function solicitudesDecididas(string $proyectoId, CarbonImmutable $inicio, CarbonImmutable $fin): array
    {
        return SolicitudResidente::query()
            ->with(['unidadPrincipal.agrupacion', 'personas', 'decididoPor'])
            ->where('proyecto_id', $proyectoId)
            ->whereIn('estado', ['aprobada', 'rechazada'])
            ->whereBetween('decidido_at', [$inicio, $fin])
            ->orderBy('decidido_at')
            ->get()
            ->map(fn (SolicitudResidente $solicitud): array => [
                'id' => (string) $solicitud->getKey(),
                'unidad' => (string) ($solicitud->unidadPrincipal?->identificador ?? ''),
                'agrupacion' => $solicitud->unidadPrincipal?->agrupacion?->nombre,
                'estado' => (string) $solicitud->estado,
                'solicitante' => $solicitud->personas->firstWhere('es_principal', true)?->nombre,
                'decidido_por' => $solicitud->decididoPor?->nombre,
                'motivo_rechazo' => $solicitud->motivo_rechazo,
                'decidido_en' => $solicitud->decidido_at?->timezone('America/Santiago')->format('Y-m-d H:i'),
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function cambiosUnidad(string $proyectoId, CarbonImmutable $inicio, CarbonImmutable $fin): array
    {
        return HistorialCambioUnidadResidente::query()
            ->with('usuario')
            ->where('proyecto_id', $proyectoId)
            ->whereBetween('created_at', [$inicio, $fin])
            ->orderBy('created_at')
            ->get()
            ->map(fn (HistorialCambioUnidadResidente $cambio): array => [
                'id' => (string) $cambio->getKey(),
                'tipo' => (string) $cambio->tipo,
                'resumen' => (string) $cambio->resumen,
                'usuario' => $cambio->usuario?->nombre,
                'datos' => $cambio->datos ?? [],
                'creado_en' => $cambio->created_at?->timezone('America/Santiago')->format('Y-m-d H:i'),
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function paquetesRecibidos(string $proyectoId, CarbonImmutable $inicio, CarbonImmutable $fin): array
    {
        return Paquete::query()
            ->with(['unidadPrincipal.agrupacion', 'residente'])
            ->where('proyecto_id', $proyectoId)
            ->whereBetween('fecha_recepcion', [$inicio, $fin])
            ->orderBy('fecha_recepcion')
            ->get()
            ->map(fn (Paquete $paquete): array => [
                'id' => (string) $paquete->getKey(),
                'descripcion' => (string) $paquete->descripcion,
                'remitente' => $paquete->remitente,
                'unidad' => (string) ($paquete->unidadPrincipal?->identificador ?? ''),
                'agrupacion' => $paquete->unidadPrincipal?->agrupacion?->nombre,
                'residente' => $paquete->residente?->nombre,
                'recibido_en' => $paquete->fecha_recepcion?->timezone('America/Santiago')->format('Y-m-d H:i'),
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function paquetesRetirados(string $proyectoId, CarbonImmutable $inicio, CarbonImmutable $fin): array
    {
        return Paquete::query()
            ->with(['unidadPrincipal.agrupacion', 'residente'])
            ->where('proyecto_id', $proyectoId)
            ->whereBetween('fecha_retiro', [$inicio, $fin])
            ->orderBy('fecha_retiro')
            ->get()
            ->map(fn (Paquete $paquete): array => [
                'id' => (string) $paquete->getKey(),
                'descripcion' => (string) $paquete->descripcion,
                'unidad' => (string) ($paquete->unidadPrincipal?->identificador ?? ''),
                'agrupacion' => $paquete->unidadPrincipal?->agrupacion?->nombre,
                'residente' => $paquete->residente?->nombre,
                'retirado_por' => $paquete->retirado_por_nombre,
                'retirado_en' => $paquete->fecha_retiro?->timezone('America/Santiago')->format('Y-m-d H:i'),
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function votacionesIniciadas(string $proyectoId, string $fecha): array
    {
        return Votacion::query()
            ->with('creador')
            ->where('proyecto_id', $proyectoId)
            ->whereDate('fecha_inicio', $fecha)
            ->orderBy('id')
            ->get()
            ->map(fn (Votacion $votacion): array => [
                'id' => (string) $votacion->getKey(),
                'titulo' => (string) $votacion->titulo,
                'descripcion' => (string) $votacion->descripcion,
                'fecha_inicio' => $votacion->fecha_inicio?->format('Y-m-d'),
                'fecha_fin' => $votacion->fecha_fin?->format('Y-m-d'),
                'creado_por' => $votacion->creador?->nombre,
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function votos(string $proyectoId, CarbonImmutable $inicio, CarbonImmutable $fin): array
    {
        $votos = VotacionVoto::query()
            ->with(['votacion', 'opcion', 'usuario'])
            ->whereHas('votacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->whereBetween('created_at', [$inicio, $fin])
            ->orderBy('created_at')
            ->get();

        $unidadesPorUsuario = $this->unidadesActivas(
            $proyectoId,
            $votos->pluck('usuario_id')->unique()->values()->all(),
        );

        return $votos
            ->map(fn (VotacionVoto $voto): array => [
                'id' => (string) $voto->getKey(),
                'votacion' => (string) ($voto->votacion?->titulo ?? ''),
                'opcion' => (string) ($voto->opcion?->etiqueta ?? ''),
                'usuario' => $voto->usuario?->nombre,
                'unidades' => $unidadesPorUsuario[(string) $voto->usuario_id] ?? [],
                'votado_en' => $voto->created_at?->timezone('America/Santiago')->format('Y-m-d H:i'),
            ])
            ->all();
    }

    /**
     * @param  array<int, mixed>  $usuarios
     * @return array<string, array<int, string>>
     */
    private function unidadesActivas(string $proyectoId, array $usuarios): array
    {
        if ($usuarios === []) {
            return [];
        }

        $vinculos = UnidadUsuario::query()
            ->with(['unidadPrincipal.agrupacion'])
            ->whereIn('usuario_id', $usuarios)
            ->where('es_actual', true)
            ->whereHas('unidadPrincipal.agrupacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->get();

        $resultado = [];

        foreach ($vinculos as $vinculo) {
            $unidad = $vinculo->unidadPrincipal;

            if ($unidad === null) {
                continue;
            }

            $etiqueta = $unidad->identificador;
            $grupo = $unidad->agrupacion?->nombre;

            if ($grupo !== null && $grupo !== '') {
                $etiqueta = "{$grupo} · {$etiqueta}";
            }

            $resultado[(string) $vinculo->usuario_id][] = $etiqueta;
        }

        foreach ($resultado as $usuarioId => $unidades) {
            $resultado[$usuarioId] = array_values(array_unique($unidades));
        }

        return $resultado;
    }
}
