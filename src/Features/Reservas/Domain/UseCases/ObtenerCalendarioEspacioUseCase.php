<?php

namespace Features\Reservas\Domain\UseCases;

use DateTimeImmutable;
use Features\Reservas\Domain\Entities\CalendarioEspacio;
use Features\Reservas\Domain\Entities\DiaCalendario;
use Features\Reservas\Domain\Entities\EstadoDia;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Exceptions\ReservaInvalidaException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class ObtenerCalendarioEspacioUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    public function execute(
        string $espacioId,
        string $proyectoId,
        string $usuarioId,
        int $anio,
        int $mes,
        bool $esGestor,
    ): CalendarioEspacio {
        if ($anio < 2000 || $anio > 2100) {
            throw ReservaInvalidaException::porque('El año seleccionado no es válido.');
        }

        if ($mes < 1 || $mes > 12) {
            throw ReservaInvalidaException::porque('El mes seleccionado no es válido.');
        }

        $espacio = $this->reservas->obtenerEspacio($espacioId, $proyectoId);

        $inicio = new DateTimeImmutable(sprintf('%04d-%02d-01', $anio, $mes));
        $fin = $inicio->modify('last day of this month');
        $reservas = $this->reservas->reservasActivasDelMes(
            $espacioId,
            $inicio->format('Y-m-d'),
            $fin->format('Y-m-d'),
        );

        $porFecha = [];
        foreach ($reservas as $reserva) {
            $porFecha[$reserva->fecha()] = $reserva;
        }

        $bloqueos = $this->reservas->bloqueosActivosDelMes(
            $espacioId,
            $inicio->format('Y-m-d'),
            $fin->format('Y-m-d'),
        );

        $bloqueosPorFecha = [];
        foreach ($bloqueos as $bloqueo) {
            $bloqueosPorFecha[$bloqueo->fecha()] = $bloqueo;
        }

        $dias = [];
        $cursor = $inicio;
        $hoy = now('America/Santiago')->toDateString();

        while ($cursor <= $fin) {
            $fecha = $cursor->format('Y-m-d');
            $reserva = $porFecha[$fecha] ?? null;
            $bloqueo = $bloqueosPorFecha[$fecha] ?? null;
            $esPropia = $reserva?->esDeUsuario($usuarioId) ?? false;

            $estado = match (true) {
                $bloqueo !== null => EstadoDia::Bloqueado,
                $reserva === null && $fecha < $hoy => EstadoDia::Pasado,
                $reserva === null => EstadoDia::Disponible,
                $esPropia && $reserva->estado() === EstadoReserva::Aprobada => EstadoDia::Propio,
                $reserva->estado() === EstadoReserva::Pendiente => EstadoDia::Pendiente,
                default => EstadoDia::Ocupado,
            };

            $dias[] = new DiaCalendario(
                fecha: $fecha,
                estado: $estado,
                esPropia: $esPropia,
                reserva: $esGestor || $esPropia ? $reserva : null,
                bloqueo: $esGestor ? $bloqueo : null,
            );

            $cursor = $cursor->modify('+1 day');
        }

        return new CalendarioEspacio(
            espacio: $espacio,
            anio: $anio,
            mes: $mes,
            dias: $dias,
        );
    }
}
