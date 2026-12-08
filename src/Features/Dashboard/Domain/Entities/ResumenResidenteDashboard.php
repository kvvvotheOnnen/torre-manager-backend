<?php

namespace Features\Dashboard\Domain\Entities;

final class ResumenResidenteDashboard
{
    /**
     * @param  NoticiaResumenDashboard[]  $noticias
     * @param  VotacionResumenDashboard[]  $votaciones
     */
    public function __construct(
        private readonly ?DeudaResidenteDashboard $deudas,
        private readonly ?ProximoGastoComunDashboard $proximoGastoComun,
        private readonly array $noticias,
        private readonly array $votaciones,
    ) {}

    public function deudas(): ?DeudaResidenteDashboard
    {
        return $this->deudas;
    }

    public function proximoGastoComun(): ?ProximoGastoComunDashboard
    {
        return $this->proximoGastoComun;
    }

    /** @return NoticiaResumenDashboard[] */
    public function noticias(): array
    {
        return $this->noticias;
    }

    /** @return VotacionResumenDashboard[] */
    public function votaciones(): array
    {
        return $this->votaciones;
    }
}
