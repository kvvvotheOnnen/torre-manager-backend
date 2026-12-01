<?php

namespace Features\GastosComunes\Domain\Entities;

final class EstadoCuentaGastoComun
{
    /**
     * @param  BoletaGastoComun[]  $boletas
     * @param  PagoGastoComun[]  $pagos
     * @param  array<int, array{descripcion: string, monto: int, periodo: string}>  $multasDetalle
     * @param  BoletaGastoComun[]  $atrasos
     */
    public function __construct(
        private readonly array $boletas,
        private readonly array $pagos,
        private readonly int $multasTotal,
        private readonly array $multasDetalle,
        private readonly array $atrasos,
        private readonly int $atrasosTotal,
        private readonly int $totalPendiente,
        private readonly int $totalPagado,
    ) {}

    /** @return BoletaGastoComun[] */
    public function boletas(): array
    {
        return $this->boletas;
    }

    /** @return PagoGastoComun[] */
    public function pagos(): array
    {
        return $this->pagos;
    }

    public function multasTotal(): int
    {
        return $this->multasTotal;
    }

    /** @return array<int, array{descripcion: string, monto: int, periodo: string}> */
    public function multasDetalle(): array
    {
        return $this->multasDetalle;
    }

    /** @return BoletaGastoComun[] */
    public function atrasos(): array
    {
        return $this->atrasos;
    }

    public function atrasosTotal(): int
    {
        return $this->atrasosTotal;
    }

    public function totalPendiente(): int
    {
        return $this->totalPendiente;
    }

    public function totalPagado(): int
    {
        return $this->totalPagado;
    }
}
