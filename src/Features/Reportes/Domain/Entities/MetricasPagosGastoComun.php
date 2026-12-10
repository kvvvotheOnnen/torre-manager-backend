<?php

namespace Features\Reportes\Domain\Entities;

/**
 * Métricas de cumplimiento de un período de gasto común.
 *
 * La base son las unidades con boleta en el período (o todas las del
 * proyecto si el período no tiene boletas). Una unidad multada es la que tuvo
 * al menos una multa vigente durante el período.
 */
final class MetricasPagosGastoComun
{
    public function __construct(
        private readonly int $unidadesBase,
        private readonly int $unidadesPagaron,
        private readonly int $unidadesMultadas,
        private readonly int $multadasPagaron,
        private readonly bool $baseEsBoletas = true,
    ) {}

    public static function vacias(): self
    {
        return new self(0, 0, 0, 0);
    }

    public function unidadesBase(): int
    {
        return $this->unidadesBase;
    }

    /** true si la base son las unidades con boleta; false si son todas las del proyecto. */
    public function baseEsBoletas(): bool
    {
        return $this->baseEsBoletas;
    }

    public function unidadesPagaron(): int
    {
        return $this->unidadesPagaron;
    }

    public function unidadesSinPago(): int
    {
        return max(0, $this->unidadesBase - $this->unidadesPagaron);
    }

    public function unidadesMultadas(): int
    {
        return $this->unidadesMultadas;
    }

    public function multadasPagaron(): int
    {
        return $this->multadasPagaron;
    }

    public function multadasSinPagar(): int
    {
        return max(0, $this->unidadesMultadas - $this->multadasPagaron);
    }

    /** Porcentaje entero (0-100) de $parte sobre $total. */
    public static function porcentaje(int $parte, int $total): int
    {
        return $total > 0 ? (int) round($parte * 100 / $total) : 0;
    }
}
