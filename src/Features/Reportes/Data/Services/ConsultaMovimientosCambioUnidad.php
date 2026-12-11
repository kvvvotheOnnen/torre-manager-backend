<?php

namespace Features\Reportes\Data\Services;

use App\Models\HistorialCambioUnidadResidente;
use App\Models\Proyecto;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\Contracts\ConsultaMovimientosCambioUnidadInterface;
use Features\Reportes\Domain\Entities\MovimientoCambioUnidad;
use Features\Reportes\Domain\Entities\PeriodoPagos;

/**
 * Lee `historial_cambios_unidad_residente` y traduce el json `datos` de cada
 * evento (mover, liberar, anexar) a movimientos del PDF. Solo usa nombres:
 * el RUT y los correos no salen en el reporte.
 */
final class ConsultaMovimientosCambioUnidad implements ConsultaMovimientosCambioUnidadInterface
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

        return HistorialCambioUnidadResidente::query()
            ->with('usuario:id,nombre')
            ->where('proyecto_id', $proyectoId)
            ->whereIn('tipo', array_keys(MovimientoCambioUnidad::ETIQUETAS))
            ->where('created_at', '>=', $inicio)
            ->where('created_at', '<', $fin)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (HistorialCambioUnidadResidente $cambio): MovimientoCambioUnidad => $this->movimiento(
                $cambio,
                $cambio->created_at->timezone($zona)->format('Y-m-d H:i'),
            ))
            ->all();
    }

    private function movimiento(HistorialCambioUnidadResidente $cambio, string $fechaHora): MovimientoCambioUnidad
    {
        $datos = is_array($cambio->datos) ? $cambio->datos : [];
        $realizadoPor = $cambio->usuario?->nombre;

        return match ((string) $cambio->tipo) {
            MovimientoCambioUnidad::CAMBIO => $this->cambio($datos, $fechaHora, $realizadoPor),
            MovimientoCambioUnidad::LIBERACION => $this->liberacion($datos, $fechaHora, $realizadoPor),
            default => $this->anexo($datos, $fechaHora, $realizadoPor),
        };
    }

    /** @param  array<string, mixed>  $datos */
    private function cambio(array $datos, string $fechaHora, ?string $realizadoPor): MovimientoCambioUnidad
    {
        $origen = $this->arreglo($datos['origen'] ?? null);
        $destino = $this->arreglo($datos['destino'] ?? null);
        $reasignaciones = $this->arreglo($datos['reasignaciones'] ?? null);
        $reservas = (int) ($this->arreglo($reasignaciones['reservas'] ?? null)['cantidad'] ?? 0);
        $paquetes = (int) ($this->arreglo($reasignaciones['paquetes'] ?? null)['cantidad'] ?? 0);

        return new MovimientoCambioUnidad(
            tipo: MovimientoCambioUnidad::CAMBIO,
            fechaHora: $fechaHora,
            residentes: $this->nombre($this->arreglo($datos['residente'] ?? null)),
            unidad: $this->etiquetaUnidad($origen),
            destino: $this->etiquetaUnidad($destino),
            agrupaciones: $this->agrupaciones([$origen, $destino]),
            realizadoPor: $realizadoPor,
            entradas: 1,
            salidas: 1,
            reasignaciones: $reservas + $paquetes,
            detalle: $this->detalleReasignaciones($reservas, $paquetes),
        );
    }

    /** @param  array<string, mixed>  $datos */
    private function liberacion(array $datos, string $fechaHora, ?string $realizadoPor): MovimientoCambioUnidad
    {
        $unidad = $this->arreglo($datos['unidad'] ?? null);
        $ocupantes = array_values(array_filter(
            is_array($datos['ocupantes'] ?? null) ? $datos['ocupantes'] : [],
            'is_array',
        ));
        $nombres = array_map(fn (array $ocupante): string => $this->nombre($ocupante), $ocupantes);
        $cantidad = count($ocupantes);

        return new MovimientoCambioUnidad(
            tipo: MovimientoCambioUnidad::LIBERACION,
            fechaHora: $fechaHora,
            residentes: $nombres === [] ? '—' : implode(', ', $nombres),
            unidad: $this->etiquetaUnidad($unidad),
            destino: null,
            agrupaciones: $this->agrupaciones([$unidad]),
            realizadoPor: $realizadoPor,
            entradas: 0,
            salidas: $cantidad,
            detalle: $cantidad.' '.($cantidad === 1 ? 'ocupante liberado' : 'ocupantes liberados'),
        );
    }

    /** @param  array<string, mixed>  $datos */
    private function anexo(array $datos, string $fechaHora, ?string $realizadoPor): MovimientoCambioUnidad
    {
        $residente = $this->arreglo($datos['residente'] ?? null);
        $unidad = $this->arreglo($datos['unidad'] ?? null);
        $vinculo = isset($residente['tipo_vinculo']) ? ucfirst((string) $residente['tipo_vinculo']) : null;

        return new MovimientoCambioUnidad(
            tipo: MovimientoCambioUnidad::ANEXO,
            fechaHora: $fechaHora,
            residentes: $this->nombre($residente),
            unidad: $this->etiquetaUnidad($unidad),
            destino: null,
            agrupaciones: $this->agrupaciones([$unidad]),
            realizadoPor: $realizadoPor,
            entradas: 1,
            salidas: 0,
            detalle: $vinculo !== null ? 'Como '.mb_strtolower($vinculo) : null,
        );
    }

    /** @return array<string, mixed> */
    private function arreglo(mixed $valor): array
    {
        return is_array($valor) ? $valor : [];
    }

    /** @param  array<string, mixed>  $persona */
    private function nombre(array $persona): string
    {
        $nombre = trim((string) ($persona['nombre'] ?? ''));

        return $nombre !== '' ? $nombre : 'Residente';
    }

    /** @param  array<string, mixed>  $unidad */
    private function etiquetaUnidad(array $unidad): string
    {
        $partes = array_values(array_filter(
            [trim((string) ($unidad['agrupacion'] ?? '')), trim((string) ($unidad['identificador'] ?? ''))],
            static fn (string $parte): bool => $parte !== '',
        ));

        return $partes === [] ? 'Unidad sin identificar' : implode(' · ', $partes);
    }

    /**
     * @param  array<int, array<string, mixed>>  $unidades
     * @return string[]
     */
    private function agrupaciones(array $unidades): array
    {
        $nombres = [];
        foreach ($unidades as $unidad) {
            $nombre = trim((string) ($unidad['agrupacion'] ?? ''));
            $nombres[] = $nombre !== '' ? $nombre : 'Sin agrupación';
        }

        return array_values(array_unique($nombres));
    }

    private function detalleReasignaciones(int $reservas, int $paquetes): ?string
    {
        $partes = [];
        if ($reservas > 0) {
            $partes[] = $reservas.' '.($reservas === 1 ? 'reserva' : 'reservas');
        }
        if ($paquetes > 0) {
            $partes[] = $paquetes.' '.($paquetes === 1 ? 'paquete' : 'paquetes');
        }

        return $partes === [] ? null : 'Reasignó '.implode(' y ', $partes);
    }
}
