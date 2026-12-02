<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Events\ReservaAprobada;
use Features\Reservas\Domain\Exceptions\AccionReservaNoPermitidaException;
use Features\Reservas\Domain\Exceptions\ReservaNoDisponibleException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Illuminate\Support\Facades\Event;

final class AprobarReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    public function execute(string $id, string $proyectoId, string $gestorId): Reserva
    {
        $reserva = $this->reservas->obtener($id, $proyectoId);

        if ($reserva->estado() !== EstadoReserva::Pendiente) {
            throw AccionReservaNoPermitidaException::porqueElEstadoNoLoPermite();
        }

        $otraActiva = $this->reservas->existeReservaActiva($reserva->espacioId(), $reserva->fecha());

        if ($otraActiva) {
            $activas = $this->reservas->reservasActivasDelMes(
                $reserva->espacioId(),
                $reserva->fecha(),
                $reserva->fecha(),
            );

            foreach ($activas as $activa) {
                if ($activa->id() !== $reserva->id()) {
                    throw ReservaNoDisponibleException::porqueElDiaEstaOcupado();
                }
            }
        }

        $actualizada = $this->reservas->actualizar($id, $proyectoId, [
            'estado' => EstadoReserva::Aprobada->value,
            'decidido_por' => $gestorId,
            'decidido_en' => now(),
        ]);

        Event::dispatch(new ReservaAprobada(
            reservaId: $actualizada->id(),
            proyectoId: $actualizada->proyectoId(),
            espacioNombre: $actualizada->espacioNombre(),
            usuarioId: $actualizada->usuarioId(),
            solicitanteNombre: $actualizada->solicitanteNombre(),
            unidadIdentificador: $actualizada->unidadIdentificador(),
            fecha: $actualizada->fecha(),
            motivo: $actualizada->motivo(),
        ));

        return $actualizada;
    }
}
