<?php

namespace Features\Reportes\Domain\Entities;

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

    public function parcial(): bool
    {
        return $this->parcial;
    }

    public function datosHasta(): ?string
    {
        return $this->datosHasta;
    }
}
