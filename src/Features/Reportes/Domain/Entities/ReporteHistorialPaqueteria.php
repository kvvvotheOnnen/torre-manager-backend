<?php

namespace Features\Reportes\Domain\Entities;

/** Contenido del PDF de historial de paquetería de un día o un mes. */
final class ReporteHistorialPaqueteria
{
    /**
     * @param  MovimientoPaquete[]  $movimientos  ordenados por fecha y hora
     */
    public function __construct(
        private readonly string $proyectoNombre,
        private readonly PeriodoPagos $periodo,
        private readonly array $movimientos,
        private readonly int $pendientesAlCierre,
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

    /** @return MovimientoPaquete[] */
    public function movimientos(): array
    {
        return $this->movimientos;
    }

    public function ingresos(): int
    {
        return count(array_filter($this->movimientos, static fn (MovimientoPaquete $m): bool => $m->esIngreso()));
    }

    public function retiros(): int
    {
        return count($this->movimientos) - $this->ingresos();
    }

    /** Paquetes recibidos y aún sin retirar al terminar el período. */
    public function pendientesAlCierre(): int
    {
        return $this->pendientesAlCierre;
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
