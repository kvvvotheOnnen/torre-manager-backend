<?php

namespace Features\Reportes\Domain\Entities;

/** Boleta de gasto común de una unidad en un periodo, con sus pagos aprobados. */
final class MovimientoGastoComunUnidad
{
    private const MESES = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
        7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    /**
     * @param  PagoMovimientoGastoComun[]  $pagos
     */
    public function __construct(
        private readonly string $periodo,
        private readonly int $cobroOrdinario,
        private readonly int $cobroExtraordinario,
        private readonly int $cobroFondoReserva,
        private readonly int $cobroConsumo,
        private readonly int $montoUsoInstalaciones,
        private readonly int $montoMultas,
        private readonly int $saldoAnterior,
        private readonly int $interesMora,
        private readonly int $totalMes,
        private readonly int $totalAPagar,
        private readonly bool $pagada,
        private readonly array $pagos = [],
    ) {}

    /** `YYYY-MM`. */
    public function periodo(): string
    {
        return $this->periodo;
    }

    /** Etiqueta corta, p. ej. `Dic 26`. */
    public function etiquetaCorta(): string
    {
        $mes = (int) substr($this->periodo, 5, 2);

        return (self::MESES[$mes] ?? $this->periodo).' '.substr($this->periodo, 2, 2);
    }

    public function cobroOrdinario(): int
    {
        return $this->cobroOrdinario;
    }

    public function cobroExtraordinario(): int
    {
        return $this->cobroExtraordinario;
    }

    public function cobroFondoReserva(): int
    {
        return $this->cobroFondoReserva;
    }

    public function cobroConsumo(): int
    {
        return $this->cobroConsumo;
    }

    public function montoUsoInstalaciones(): int
    {
        return $this->montoUsoInstalaciones;
    }

    public function montoMultas(): int
    {
        return $this->montoMultas;
    }

    public function saldoAnterior(): int
    {
        return $this->saldoAnterior;
    }

    public function interesMora(): int
    {
        return $this->interesMora;
    }

    /** Cargos del mes, sin el saldo arrastrado. */
    public function totalMes(): int
    {
        return $this->totalMes;
    }

    /** Total de la boleta: cargos del mes más saldo anterior. */
    public function totalAPagar(): int
    {
        return $this->totalAPagar;
    }

    public function pagada(): bool
    {
        return $this->pagada;
    }

    /** @return PagoMovimientoGastoComun[] */
    public function pagos(): array
    {
        return $this->pagos;
    }

    public function montoPagado(): int
    {
        return array_sum(array_map(
            static fn (PagoMovimientoGastoComun $pago): int => $pago->monto(),
            $this->pagos,
        ));
    }
}
