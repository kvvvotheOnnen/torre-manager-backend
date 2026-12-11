<?php

namespace Features\Reportes\Domain\Entities;

use Features\Reportes\Domain\Services\SerieTemporalMovimientos;

/** Contenido del PDF de historial de solicitudes de residente de un día o un mes. */
final class ReporteHistorialSolicitudesResidente
{
    /**
     * @param  MovimientoSolicitudResidente[]  $movimientos  ordenados por fecha y hora
     */
    public function __construct(
        private readonly string $proyectoNombre,
        private readonly PeriodoPagos $periodo,
        private readonly array $movimientos,
        private readonly int $pendientesAlCierre = 0,
        private readonly bool $parcial = false,
        private readonly ?string $datosHasta = null,
    ) {}

    public function proyectoNombre(): string
    {
        return $this->proyectoNombre;
    }

    public function periodo(): PeriodoPagos
    {
        return $this->periodo;
    }

    /** @return MovimientoSolicitudResidente[] */
    public function movimientos(): array
    {
        return $this->movimientos;
    }

    public function cantidad(string $tipo): int
    {
        return count($this->deTipo($tipo));
    }

    /** Personas incluidas en las solicitudes recibidas en el período. */
    public function personasRecibidas(): int
    {
        return array_sum(array_map(
            static fn (MovimientoSolicitudResidente $m): int => $m->personas(),
            $this->deTipo(MovimientoSolicitudResidente::RECEPCION),
        ));
    }

    /** Solicitudes recibidas y aún sin decidir al terminar el período. */
    public function pendientesAlCierre(): int
    {
        return $this->pendientesAlCierre;
    }

    /** Promedio de horas entre la recepción y la decisión; null sin decisiones. */
    public function tiempoRespuestaPromedioHoras(): ?float
    {
        $horas = array_values(array_filter(array_map(
            static fn (MovimientoSolicitudResidente $m): ?float => $m->esDecision() ? $m->horasRespuesta() : null,
            $this->movimientos,
        ), static fn (?float $valor): bool => $valor !== null));

        return $horas === [] ? null : array_sum($horas) / count($horas);
    }

    /**
     * Solicitudes recibidas por tipo de vínculo, de más a menos.
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function solicitudesPorVinculo(): array
    {
        return $this->rankingRecibidas(static fn (MovimientoSolicitudResidente $m): string => $m->vinculoLegible());
    }

    /**
     * Solicitudes recibidas por origen, de más a menos.
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function solicitudesPorOrigen(): array
    {
        return $this->rankingRecibidas(static fn (MovimientoSolicitudResidente $m): string => $m->origenLegible());
    }

    /**
     * Movimientos por franja de 2 horas (diario) o por día (mensual).
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function actividadEnElTiempo(): array
    {
        return SerieTemporalMovimientos::contar($this->periodo, array_map(
            static fn (MovimientoSolicitudResidente $m): string => $m->fechaHora(),
            $this->movimientos,
        ));
    }

    public function parcial(): bool
    {
        return $this->parcial;
    }

    public function datosHasta(): ?string
    {
        return $this->datosHasta;
    }

    /** @return MovimientoSolicitudResidente[] */
    private function deTipo(string $tipo): array
    {
        return array_values(array_filter(
            $this->movimientos,
            static fn (MovimientoSolicitudResidente $m): bool => $m->tipo() === $tipo,
        ));
    }

    /**
     * @param  callable(MovimientoSolicitudResidente): string  $clave
     * @return array<int, array{0: string, 1: int}>
     */
    private function rankingRecibidas(callable $clave): array
    {
        $conteo = [];
        foreach ($this->deTipo(MovimientoSolicitudResidente::RECEPCION) as $movimiento) {
            $etiqueta = $clave($movimiento);
            $conteo[$etiqueta] = ($conteo[$etiqueta] ?? 0) + 1;
        }

        return SerieTemporalMovimientos::ranking($conteo);
    }
}
