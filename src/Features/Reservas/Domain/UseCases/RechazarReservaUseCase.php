<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Events\ReservaRechazada;
use Features\Reservas\Domain\Exceptions\AccionReservaNoPermitidaException;
use Features\Reservas\Domain\Exceptions\ReservaInvalidaException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Illuminate\Support\Facades\Event;

final class RechazarReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    public function execute(
        string $id,
        string $proyectoId,
        string $gestorId,
        string $motivoRechazo,
    ): Reserva {
        $reserva = $this->reservas->obtener($id, $proyectoId);

        if ($reserva->estado() !== EstadoReserva::Pendiente) {
            throw AccionReservaNoPermitidaException::porqueElEstadoNoLoPermite();
        }

        $motivoRechazo = trim($motivoRechazo);

        if ($motivoRechazo === '') {
            throw ReservaInvalidaException::porque('Debes indicar el motivo del rechazo.');
        }

        if (mb_strlen($motivoRechazo) > 100) {
            throw ReservaInvalidaException::porque(
                'El motivo del rechazo no puede superar los 100 caracteres.'
            );
        }

        $actualizada = $this->reservas->actualizar($id, $proyectoId, [
            'estado' => EstadoReserva::Rechazada->value,
            'motivo_rechazo' => $motivoRechazo,
            'decidido_por' => $gestorId,
            'decidido_en' => now(),
        ]);

        Event::dispatch(new ReservaRechazada(
            reservaId: $actualizada->id(),
            proyectoId: $actualizada->proyectoId(),
            espacioNombre: $actualizada->espacioNombre(),
            usuarioId: $actualizada->usuarioId(),
            solicitanteNombre: $actualizada->solicitanteNombre(),
            unidadIdentificador: $actualizada->unidadIdentificador(),
            fecha: $actualizada->fecha(),
            motivoRechazo: $motivoRechazo,
        ));

        return $actualizada;
    }
}
