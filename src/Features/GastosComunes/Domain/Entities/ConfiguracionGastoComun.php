<?php

namespace Features\GastosComunes\Domain\Entities;

final class ConfiguracionGastoComun
{
    /**
     * @param  TarifaClasificacionGastoComun[]  $tarifas
     */
    public function __construct(
        private readonly string $proyectoId,
        private readonly int $diaGeneracion,
        private readonly float $tasaFondoReserva,
        private readonly float $tasaInteresMora,
        private readonly float $tarifaM3AguaCaliente,
        private readonly array $tarifas,
        private readonly ResumenAlicuotas $resumenAlicuotas,
        private readonly bool $configurada,
    ) {}

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function diaGeneracion(): int
    {
        return $this->diaGeneracion;
    }

    public function tasaFondoReserva(): float
    {
        return $this->tasaFondoReserva;
    }

    public function tasaInteresMora(): float
    {
        return $this->tasaInteresMora;
    }

    public function tarifaM3AguaCaliente(): float
    {
        return $this->tarifaM3AguaCaliente;
    }

    /** @return TarifaClasificacionGastoComun[] */
    public function tarifas(): array
    {
        return $this->tarifas;
    }

    public function resumenAlicuotas(): ResumenAlicuotas
    {
        return $this->resumenAlicuotas;
    }

    public function configurada(): bool
    {
        return $this->configurada;
    }
}
