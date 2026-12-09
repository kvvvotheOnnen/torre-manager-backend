<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\EstadoPagoReserva;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Events\ReservaAprobada;
use Features\Reservas\Domain\Exceptions\AccionReservaNoPermitidaException;
use Features\Reservas\Domain\Exceptions\ReservaInvalidaException;
use Features\Reservas\Domain\Exceptions\ReservaNoDisponibleException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Illuminate\Support\Facades\Event;

final class AprobarReservaUseCase
{
    private const HORAS_PAGO = 7;

    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    public function execute(
        string $id,
        string $proyectoId,
        string $gestorId,
        int $monto,
    ): Reserva {
        $reserva = $this->reservas->obtener($id, $proyectoId);

        if ($reserva->estado() !== EstadoReserva::Pendiente) {
            throw AccionReservaNoPermitidaException::porqueElEstadoNoLoPermite();
        }

        if ($monto < 0) {
            throw ReservaInvalidaException::porque('El monto no puede ser negativo.');
        }

        if ($this->reservas->existeBloqueoActivo($reserva->espacioId(), $reserva->fecha())) {
            throw ReservaNoDisponibleException::porqueElDiaEstaOcupado();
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

        $espacio = $this->reservas->obtenerEspacio($reserva->espacioId(), $proyectoId);
        $requierePago = $monto > 0;
        $expiraEn = $requierePago ? now()->addHours(self::HORAS_PAGO) : null;

        $actualizada = $this->reservas->actualizar($id, $proyectoId, [
            'estado' => EstadoReserva::Aprobada->value,
            'monto' => $monto,
            'estado_pago' => $requierePago
                ? EstadoPagoReserva::Pendiente->value
                : null,
            'pago_expira_en' => $expiraEn,
            'precio_referencia' => $espacio->precioReferencia(),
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
            monto: $actualizada->monto(),
            pagoExpiraEn: $actualizada->pagoExpiraEn(),
        ));

        return $actualizada;
    }
}
