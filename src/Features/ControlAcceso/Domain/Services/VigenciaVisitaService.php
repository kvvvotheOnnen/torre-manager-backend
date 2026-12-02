<?php

namespace Features\ControlAcceso\Domain\Services;

use Carbon\CarbonImmutable;
use Features\ControlAcceso\Domain\Entities\ConfiguracionControlAcceso;
use Features\ControlAcceso\Domain\Entities\EstadoVisita;
use Features\ControlAcceso\Domain\Entities\Visita;
use Features\ControlAcceso\Domain\Exceptions\ControlAccesoInvalidoException;
use Features\ControlAcceso\Domain\Exceptions\EstacionamientoNoDisponibleException;
use Features\ControlAcceso\Domain\Exceptions\VisitaNoDisponibleException;

final class VigenciaVisitaService
{
    public function ahoraLocal(ConfiguracionControlAcceso $configuracion): CarbonImmutable
    {
        return CarbonImmutable::now($configuracion->zonaHoraria());
    }

    public function hoy(ConfiguracionControlAcceso $configuracion): string
    {
        return $this->ahoraLocal($configuracion)->format('Y-m-d');
    }

    public function validarCreacion(
        string $fecha,
        string $horaDesde,
        string $horaHasta,
        bool $requiereEstacionamiento,
        ConfiguracionControlAcceso $configuracion,
    ): void {
        $ahora = $this->ahoraLocal($configuracion);
        $hoy = $ahora->format('Y-m-d');

        if ($fecha < $hoy) {
            throw ControlAccesoInvalidoException::porque('La fecha de la visita no puede ser anterior a hoy.');
        }

        if ($horaHasta <= $horaDesde) {
            throw ControlAccesoInvalidoException::porque('La hora de término debe ser posterior a la hora de inicio.');
        }

        if ($fecha === $hoy && $ahora->format('H:i') > $horaHasta) {
            throw ControlAccesoInvalidoException::porque('La ventana de la visita ya terminó.');
        }

        if ($requiereEstacionamiento
            && $fecha === $hoy
            && $ahora->format('H:i') > $configuracion->horaLimiteEstacionamientoVisita()) {
            throw EstacionamientoNoDisponibleException::porqueFueraDeHorario(
                $configuracion->horaLimiteEstacionamientoVisita(),
            );
        }
    }

    public function validarAccesoVisita(Visita $visita, ConfiguracionControlAcceso $configuracion): void
    {
        if (! $visita->estado()->estaActiva()) {
            throw VisitaNoDisponibleException::porqueNoEstaActiva();
        }

        $ahora = $this->ahoraLocal($configuracion);

        if ($visita->fecha() !== $ahora->format('Y-m-d')) {
            throw VisitaNoDisponibleException::porqueLaFechaPaso();
        }

        $limite = CarbonImmutable::parse(
            $visita->fecha().' '.$visita->horaHasta(),
            $configuracion->zonaHoraria(),
        )->addMinutes($configuracion->minutosTolerancia());

        if ($ahora->greaterThan($limite)) {
            throw VisitaNoDisponibleException::porqueLaFechaPaso();
        }
    }

    public function puedeUsarEstacionamientoVisita(ConfiguracionControlAcceso $configuracion): bool
    {
        return $this->ahoraLocal($configuracion)->format('H:i')
            <= $configuracion->horaLimiteEstacionamientoVisita();
    }

    public function vigenciaEstacionamiento(
        Visita $visita,
        ConfiguracionControlAcceso $configuracion,
    ): CarbonImmutable {
        $hora = min(
            $visita->horaHasta(),
            $configuracion->horaLimiteEstacionamientoVisita(),
        );

        return CarbonImmutable::parse(
            $visita->fecha().' '.$hora,
            $configuracion->zonaHoraria(),
        )->setTimezone((string) config('app.timezone', 'UTC'));
    }

    public function horaHastaVisitaEspontanea(ConfiguracionControlAcceso $configuracion): string
    {
        $ahora = $this->ahoraLocal($configuracion);

        return $ahora->format('H:i') <= $configuracion->horaLimiteEstacionamientoVisita()
            ? $configuracion->horaLimiteEstacionamientoVisita()
            : '23:59';
    }

    public function estadoVencido(Visita $visita, ConfiguracionControlAcceso $configuracion): bool
    {
        if ($visita->estado() !== EstadoVisita::Autorizada) {
            return false;
        }

        $limite = CarbonImmutable::parse(
            $visita->fecha().' '.$visita->horaHasta(),
            $configuracion->zonaHoraria(),
        )->addMinutes($configuracion->minutosTolerancia());

        return $this->ahoraLocal($configuracion)->greaterThan($limite);
    }
}
