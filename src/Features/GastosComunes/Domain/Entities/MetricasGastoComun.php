<?php

namespace Features\GastosComunes\Domain\Entities;

final class MetricasGastoComun
{
    /**
     * @param  PeriodoMetricaGastoComun[]  $periodos
     * @param  PuntoRecaudacionGastoComun[]  $recaudacion
     */
    public function __construct(
        private readonly ?string $periodoSeleccionado,
        private readonly ?string $periodoNombre,
        private readonly int $totalUnidades,
        private readonly int $unidadesPagadas,
        private readonly float $porcentajePagado,
        private readonly int $montoRecaudado,
        private readonly int $montoEmitido,
        private readonly int $montoGastosOrdinarios,
        private readonly array $periodos,
        private readonly array $recaudacion,
    ) {}

    public function periodoSeleccionado(): ?string
    {
        return $this->periodoSeleccionado;
    }

    public function periodoNombre(): ?string
    {
        return $this->periodoNombre;
    }

    public function totalUnidades(): int
    {
        return $this->totalUnidades;
    }

    public function unidadesPagadas(): int
    {
        return $this->unidadesPagadas;
    }

    public function porcentajePagado(): float
    {
        return $this->porcentajePagado;
    }

    public function montoRecaudado(): int
    {
        return $this->montoRecaudado;
    }

    public function montoEmitido(): int
    {
        return $this->montoEmitido;
    }

    public function montoGastosOrdinarios(): int
    {
        return $this->montoGastosOrdinarios;
    }

    /** @return PeriodoMetricaGastoComun[] */
    public function periodos(): array
    {
        return $this->periodos;
    }

    /** @return PuntoRecaudacionGastoComun[] */
    public function recaudacion(): array
    {
        return $this->recaudacion;
    }
}
