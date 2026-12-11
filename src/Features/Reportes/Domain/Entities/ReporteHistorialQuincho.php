<?php

namespace Features\Reportes\Domain\Entities;

use Features\Reportes\Domain\Services\SerieTemporalMovimientos;

/** Contenido del PDF de historial del quincho de un día o un mes. */
final class ReporteHistorialQuincho
{
    /**
     * @param  MovimientoReserva[]  $movimientos  ordenados por fecha y hora
     */
    public function __construct(
        private readonly string $proyectoNombre,
        private readonly PeriodoPagos $periodo,
        private readonly array $movimientos,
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

    /** @return MovimientoReserva[] */
    public function movimientos(): array
    {
        return $this->movimientos;
    }

    public function cantidad(string $tipo): int
    {
        return count(array_filter(
            $this->movimientos,
            static fn (MovimientoReserva $movimiento): bool => $movimiento->tipo() === $tipo,
        ));
    }

    public function montoPagado(): int
    {
        return array_sum(array_map(
            static fn (MovimientoReserva $movimiento): int => $movimiento->monto(),
            $this->movimientos,
        ));
    }

    /**
     * Movimientos por franja de 2 horas (diario) o por día (mensual).
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function actividadEnElTiempo(): array
    {
        return SerieTemporalMovimientos::contar($this->periodo, array_map(
            static fn (MovimientoReserva $m): string => $m->fechaHora(),
            $this->movimientos,
        ));
    }

    /**
     * Reservas pedidas en el período por cada espacio, de más a menos.
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function solicitudesPorEspacio(): array
    {
        $conteo = [];
        foreach ($this->movimientos as $movimiento) {
            if ($movimiento->tipo() === MovimientoReserva::SOLICITUD) {
                $conteo[$movimiento->espacio()] = ($conteo[$movimiento->espacio()] ?? 0) + 1;
            }
        }

        return SerieTemporalMovimientos::ranking($conteo);
    }

    public function parcial(): bool
    {
        return $this->parcial;
    }

    public function datosHasta(): ?string
    {
        return $this->datosHasta;
    }
}
