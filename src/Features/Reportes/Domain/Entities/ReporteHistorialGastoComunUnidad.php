<?php

namespace Features\Reportes\Domain\Entities;

/**
 * Historial de gasto común de una unidad en un rango de meses.
 *
 * Las boletas arrastran el saldo impago al mes siguiente (`saldo_anterior`),
 * por eso la deuda vigente es el total de la última boleta si está pendiente,
 * y lo emitido se suma con los cargos de cada mes, sin el saldo arrastrado.
 */
final class ReporteHistorialGastoComunUnidad
{
    /**
     * @param  MovimientoGastoComunUnidad[]  $movimientos  ordenados por periodo
     */
    public function __construct(
        private readonly string $proyectoNombre,
        private readonly string $unidad,
        private readonly string $desde,
        private readonly string $hasta,
        private readonly array $movimientos,
    ) {}

    public function proyectoNombre(): string
    {
        return $this->proyectoNombre;
    }

    public function unidad(): string
    {
        return $this->unidad;
    }

    public function desde(): string
    {
        return $this->desde;
    }

    public function hasta(): string
    {
        return $this->hasta;
    }

    /** @return MovimientoGastoComunUnidad[] */
    public function movimientos(): array
    {
        return $this->movimientos;
    }

    public function totalEmitido(): int
    {
        return $this->sumar(static fn (MovimientoGastoComunUnidad $m): int => $m->totalMes());
    }

    public function totalPagado(): int
    {
        return $this->sumar(static fn (MovimientoGastoComunUnidad $m): int => $m->montoPagado());
    }

    public function deudaActual(): int
    {
        $clave = array_key_last($this->movimientos);
        $ultimo = $clave === null ? null : $this->movimientos[$clave];

        return $ultimo !== null && ! $ultimo->pagada()
            ? $ultimo->totalAPagar()
            : 0;
    }

    public function periodosPagados(): int
    {
        return count(array_filter(
            $this->movimientos,
            static fn (MovimientoGastoComunUnidad $m): bool => $m->pagada(),
        ));
    }

    public function periodosPendientes(): int
    {
        return count($this->movimientos) - $this->periodosPagados();
    }

    public function porcentajeAlDia(): int
    {
        $total = count($this->movimientos);

        return $total > 0 ? (int) round($this->periodosPagados() * 100 / $total) : 0;
    }

    public function totalMultas(): int
    {
        return $this->sumar(static fn (MovimientoGastoComunUnidad $m): int => $m->montoMultas());
    }

    public function totalIntereses(): int
    {
        return $this->sumar(static fn (MovimientoGastoComunUnidad $m): int => $m->interesMora());
    }

    /** @return array<int, array{0: string, 1: int}> cargos del mes por periodo */
    public function emitidoPorMes(): array
    {
        return array_map(
            static fn (MovimientoGastoComunUnidad $m): array => [$m->etiquetaCorta(), $m->totalMes()],
            $this->movimientos,
        );
    }

    /** @return array<int, array{0: string, 1: int}> composición de lo cobrado, sin conceptos en cero */
    public function composicionCobros(): array
    {
        $conceptos = [
            'Gasto ordinario' => fn (MovimientoGastoComunUnidad $m): int => $m->cobroOrdinario(),
            'Gasto extraordinario' => fn (MovimientoGastoComunUnidad $m): int => $m->cobroExtraordinario(),
            'Fondo de reserva' => fn (MovimientoGastoComunUnidad $m): int => $m->cobroFondoReserva(),
            'Consumos' => fn (MovimientoGastoComunUnidad $m): int => $m->cobroConsumo(),
            'Uso de instalaciones' => fn (MovimientoGastoComunUnidad $m): int => $m->montoUsoInstalaciones(),
            'Multas' => fn (MovimientoGastoComunUnidad $m): int => $m->montoMultas(),
            'Intereses por mora' => fn (MovimientoGastoComunUnidad $m): int => $m->interesMora(),
        ];

        $serie = [];
        foreach ($conceptos as $etiqueta => $valor) {
            $total = $this->sumar($valor);
            if ($total > 0) {
                $serie[] = [$etiqueta, $total];
            }
        }

        return $serie;
    }

    private function sumar(callable $valor): int
    {
        return array_sum(array_map($valor, $this->movimientos));
    }
}
