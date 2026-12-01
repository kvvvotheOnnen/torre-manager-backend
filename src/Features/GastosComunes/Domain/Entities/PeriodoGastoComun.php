<?php

namespace Features\GastosComunes\Domain\Entities;

final class PeriodoGastoComun
{
    public function __construct(
        private readonly ?string $id,
        private readonly string $proyectoId,
        private readonly string $periodo,
        private readonly string $periodoNombre,
        private readonly int $totalGastosOrdinarios,
        private readonly int $totalGastosExtraordinarios,
        private readonly float $tasaFondoReserva,
        private readonly float $tasaInteresMora,
        private readonly float $tarifaM3AguaCaliente,
        private readonly EstadoPeriodoGastoComun $estado,
        private readonly ?string $generadoEn,
        private readonly ?string $generadoPor,
        private readonly int $boletasGeneradas,
        private readonly bool $existe,
    ) {}

    public function id(): ?string
    {
        return $this->id;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function periodo(): string
    {
        return $this->periodo;
    }

    public function periodoNombre(): string
    {
        return $this->periodoNombre;
    }

    public function totalGastosOrdinarios(): int
    {
        return $this->totalGastosOrdinarios;
    }

    public function totalGastosExtraordinarios(): int
    {
        return $this->totalGastosExtraordinarios;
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

    public function estado(): EstadoPeriodoGastoComun
    {
        return $this->estado;
    }

    public function generadoEn(): ?string
    {
        return $this->generadoEn;
    }

    public function generadoPor(): ?string
    {
        return $this->generadoPor;
    }

    public function boletasGeneradas(): int
    {
        return $this->boletasGeneradas;
    }

    public function existe(): bool
    {
        return $this->existe;
    }
}
