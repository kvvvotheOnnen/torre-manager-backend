<?php

namespace Features\Dashboard\Domain\Entities;

final class MetricasOperativasDashboard
{
    public function __construct(
        private readonly ?MetricasGastosComunesDashboard $gastosComunes,
        private readonly ?MetricasVotacionesDashboard $votaciones,
        private readonly ?MetricasUnidadesDashboard $unidades,
        private readonly ?int $reservasPendientes,
        private readonly ?int $paquetesPendientes,
        private readonly ?int $publicacionesPendientes,
        private readonly ?int $publicacionesDisponibles,
        private readonly ?int $solicitudesResidentesPendientes,
        private readonly ?MetricasControlAccesoDashboard $controlAcceso,
        private readonly ?MetricasRecaudacionReservasDashboard $recaudacionReservas = null,
    ) {}

    public function recaudacionReservas(): ?MetricasRecaudacionReservasDashboard
    {
        return $this->recaudacionReservas;
    }

    public function gastosComunes(): ?MetricasGastosComunesDashboard
    {
        return $this->gastosComunes;
    }

    public function votaciones(): ?MetricasVotacionesDashboard
    {
        return $this->votaciones;
    }

    public function unidades(): ?MetricasUnidadesDashboard
    {
        return $this->unidades;
    }

    public function reservasPendientes(): ?int
    {
        return $this->reservasPendientes;
    }

    public function paquetesPendientes(): ?int
    {
        return $this->paquetesPendientes;
    }

    public function publicacionesPendientes(): ?int
    {
        return $this->publicacionesPendientes;
    }

    public function publicacionesDisponibles(): ?int
    {
        return $this->publicacionesDisponibles;
    }

    public function solicitudesResidentesPendientes(): ?int
    {
        return $this->solicitudesResidentesPendientes;
    }

    public function controlAcceso(): ?MetricasControlAccesoDashboard
    {
        return $this->controlAcceso;
    }
}
