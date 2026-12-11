<?php

namespace Features\Reportes\Domain\Entities;

use Features\Reportes\Domain\Services\SerieTemporalMovimientos;

/** Contenido del PDF de historial de cambios de unidad de un día o un mes. */
final class ReporteHistorialCambioUnidad
{
    /**
     * @param  MovimientoCambioUnidad[]  $movimientos  ordenados por fecha y hora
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

    /** @return MovimientoCambioUnidad[] */
    public function movimientos(): array
    {
        return $this->movimientos;
    }

    public function cantidad(string $tipo): int
    {
        return count(array_filter(
            $this->movimientos,
            static fn (MovimientoCambioUnidad $movimiento): bool => $movimiento->tipo() === $tipo,
        ));
    }

    public function entradas(): int
    {
        return $this->sumar(static fn (MovimientoCambioUnidad $m): int => $m->entradas());
    }

    public function salidas(): int
    {
        return $this->sumar(static fn (MovimientoCambioUnidad $m): int => $m->salidas());
    }

    /** Ocupantes que dejaron su unidad por una liberación. */
    public function ocupantesLiberados(): int
    {
        return $this->sumar(static fn (MovimientoCambioUnidad $m): int => $m->tipo() === MovimientoCambioUnidad::LIBERACION ? $m->salidas() : 0);
    }

    public function reasignaciones(): int
    {
        return $this->sumar(static fn (MovimientoCambioUnidad $m): int => $m->reasignaciones());
    }

    /**
     * Cantidad de movimientos de cada tipo, en orden fijo.
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function cambiosPorTipo(): array
    {
        $serie = [];
        foreach (MovimientoCambioUnidad::ETIQUETAS as $tipo => $etiqueta) {
            $serie[] = [$etiqueta, $this->cantidad($tipo)];
        }

        return $serie;
    }

    /**
     * Movimientos por franja de 2 horas (diario) o por día (mensual).
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function actividadEnElTiempo(): array
    {
        return SerieTemporalMovimientos::contar($this->periodo, array_map(
            static fn (MovimientoCambioUnidad $m): string => $m->fechaHora(),
            $this->movimientos,
        ));
    }

    /**
     * Agrupaciones (torres, bloques) que participan en más movimientos.
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function agrupacionesConMasCambios(int $limite = 5): array
    {
        $conteo = [];
        foreach ($this->movimientos as $movimiento) {
            foreach ($movimiento->agrupaciones() as $agrupacion) {
                $conteo[$agrupacion] = ($conteo[$agrupacion] ?? 0) + 1;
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

    /** @param  callable(MovimientoCambioUnidad): int  $valor */
    private function sumar(callable $valor): int
    {
        return array_sum(array_map($valor, $this->movimientos));
    }
}
