<?php

namespace Features\Reportes\Domain\Entities;

/** Un pago aprobado de gasto común, tal como se muestra en el reporte. */
final class FilaPagoGastoComun
{
    public function __construct(
        private readonly string $unidad,
        private readonly int $multa,
        private readonly int $total,
        private readonly string $pagadoEn,
    ) {}

    public function unidad(): string
    {
        return $this->unidad;
    }

    public function multa(): int
    {
        return $this->multa;
    }

    /** Monto pagado por la boleta, sin multas. */
    public function gastoComun(): int
    {
        return $this->total - $this->multa;
    }

    public function total(): int
    {
        return $this->total;
    }

    /** Fecha y hora local del pago (dd/mm/aaaa hh:mm). */
    public function pagadoEn(): string
    {
        return $this->pagadoEn;
    }
}
