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
    ) {}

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
