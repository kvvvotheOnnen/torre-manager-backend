<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Events\ReservaCancelada;
use Features\Reservas\Domain\Exceptions\AccionReservaNoPermitidaException;
use Features\Reservas\Domain\Exceptions\ReservaInvalidaException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Illuminate\Support\Facades\Event;

final class CancelarReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    public function execute(string $id, string $proyectoId, string $usuarioId): Reserva
    {
        $reserva = $this->reservas->obtener($id, $proyectoId);

        if (! $reserva->esDeUsuario($usuarioId)) {
            throw AccionReservaNoPermitidaException::porqueNoEsPropia();
        }

        if (! $reserva->estado()->estaActiva()) {
            throw AccionReservaNoPermitidaException::porqueElEstadoNoLoPermite();
        }

        if ($reserva->estaPagada()) {
            throw ReservaInvalidaException::porque('No puedes cancelar una reserva que ya fue pagada.');
        }

        if ($reserva->fecha() <= now()->format('Y-m-d')) {
            throw ReservaInvalidaException::porque('Solo puedes cancelar reservas futuras.');
        }

        $actualizada = $this->reservas->actualizar($id, $proyectoId, [
            'estado' => EstadoReserva::Cancelada->value,
        ]);

        Event::dispatch(new ReservaCancelada(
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
