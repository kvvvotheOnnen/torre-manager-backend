<?php

namespace Features\Reportes\Domain\Entities;

/** Pagos de gasto común de un período, ordenados del más antiguo al más reciente. */
final class ReportePagosGastoComun
{
    /** @param FilaPagoGastoComun[] $filas */
    public function __construct(
        private readonly string $proyectoNombre,
        private readonly PeriodoPagos $periodo,
        private readonly array $filas,
        private readonly ?MetricasPagosGastoComun $metricas = null,
        private readonly bool $parcial = false,
        private readonly ?string $datosHasta = null,
    ) {}

    public function metricas(): MetricasPagosGastoComun
    {
        return $this->metricas ?? MetricasPagosGastoComun::vacias();
    }

    /** Vista previa de un período en curso: no es el reporte oficial. */
    public function parcial(): bool
    {
        return $this->parcial;
    }

    /** Hora local (dd/mm/aaaa hh:mm) hasta la que llegan los datos de una vista previa. */
    public function datosHasta(): ?string
    {
        return $this->datosHasta;
    }

    public function proyectoNombre(): string
    {
        return $this->proyectoNombre;
    }

    public function periodo(): PeriodoPagos
    {
        return $this->periodo;
    }

    /** @return FilaPagoGastoComun[] */
    public function filas(): array
    {
        return $this->filas;
    }

    public function totalMultas(): int
    {
        return array_sum(array_map(static fn (FilaPagoGastoComun $f): int => $f->multa(), $this->filas));
    }

    public function totalGastoComun(): int
    {
        return array_sum(array_map(static fn (FilaPagoGastoComun $f): int => $f->gastoComun(), $this->filas));
    }

    public function totalPagado(): int
    {
        return array_sum(array_map(static fn (FilaPagoGastoComun $f): int => $f->total(), $this->filas));
    }
}
