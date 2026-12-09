<?php

namespace Features\GastosComunes\Domain\Entities;

final class BoletaGastoComun
{
    public function __construct(
        private readonly string $id,
        private readonly string $periodo,
        private readonly string $periodoNombre,
        private readonly string $unidadPrincipalId,
        private readonly string $unidadIdentificador,
        private readonly ?string $agrupacionNombre,
        private readonly ?string $clasificacionId,
        private readonly string $clasificacionNombre,
        private readonly float $alicuota,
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
        private readonly EstadoBoletaGastoComun $estado,
        private readonly ?string $fechaGeneracion = null,
        private readonly bool $puedePagarSoloGasto = true,
        private readonly bool $multasPagadas = false,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function periodo(): string
    {
        return $this->periodo;
    }

    public function periodoNombre(): string
    {
        return $this->periodoNombre;
    }

    public function unidadPrincipalId(): string
    {
        return $this->unidadPrincipalId;
    }

    public function unidadIdentificador(): string
    {
        return $this->unidadIdentificador;
    }

    public function agrupacionNombre(): ?string
    {
        return $this->agrupacionNombre;
    }

    public function clasificacionId(): ?string
    {
        return $this->clasificacionId;
    }

    public function clasificacionNombre(): string
    {
        return $this->clasificacionNombre;
    }

    public function alicuota(): float
    {
        return $this->alicuota;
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

    public function totalMes(): int
    {
        return $this->totalMes;
    }

    public function totalAPagar(): int
    {
        return $this->totalAPagar;
    }

    public function estado(): EstadoBoletaGastoComun
    {
        return $this->estado;
    }

    public function fechaGeneracion(): ?string
    {
        return $this->fechaGeneracion;
    }

    public function totalConMultas(): int
    {
        return $this->totalAPagar + $this->montoMultas;
    }

    public function puedePagarSoloGasto(): bool
    {
        return $this->puedePagarSoloGasto;
    }

    public function multasObligatorias(): bool
    {
        return $this->montoMultas > 0 && ! $this->puedePagarSoloGasto;
    }

    public function multasPagadas(): bool
    {
        return $this->multasPagadas;
    }
}
