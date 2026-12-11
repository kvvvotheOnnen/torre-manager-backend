<?php

namespace Features\Reportes\Domain\Entities;

/** Pago aprobado de una boleta de gasto común, en hora local. */
final class PagoMovimientoGastoComun
{
    public function __construct(
        private readonly string $fechaHora,
        private readonly int $monto,
        private readonly string $medio,
    ) {}

    /** `Y-m-d H:i` en la zona del reporte. */
    public function fechaHora(): string
    {
        return $this->fechaHora;
    }

    public function monto(): int
    {
        return $this->monto;
    }

    public function medio(): string
    {
        return $this->medio;
    }
}
