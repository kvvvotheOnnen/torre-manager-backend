<?php

namespace Features\Reportes\Domain\Entities;

use Features\Reportes\Domain\Services\SerieTemporalMovimientos;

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

    /**
     * Movimientos por franja de 2 horas (diario) o por día (mensual).
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function actividadEnElTiempo(): array
    {
        return SerieTemporalMovimientos::contar($this->periodo, array_map(
            static fn (MovimientoPaquete $m): string => $m->fechaHora(),
            $this->movimientos,
        ));
    }

    /**
     * Unidades que más paquetes recibieron en el período.
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function unidadesConMasIngresos(int $limite = 5): array
    {
        $conteo = [];
        foreach ($this->movimientos as $movimiento) {
            if ($movimiento->esIngreso()) {
                $conteo[$movimiento->unidad()] = ($conteo[$movimiento->unidad()] ?? 0) + 1;
            }
        }

        return SerieTemporalMovimientos::ranking($conteo, $limite);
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
