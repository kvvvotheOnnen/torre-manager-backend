<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Reservas\Domain\Entities\BloqueoReserva;
use Features\Reservas\Domain\Exceptions\ReservaInvalidaException;
use Features\Reservas\Domain\Exceptions\ReservaNoDisponibleException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class BloquearDiaReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
    ) {}

    public function execute(
        string $proyectoId,
        string $espacioId,
        string $fecha,
        string $motivo,
        string $usuarioId,
    ): BloqueoReserva {
        $this->reservas->obtenerEspacio($espacioId, $proyectoId);

        $hoy = now('America/Santiago')->toDateString();
        if ($fecha < $hoy) {
            throw ReservaInvalidaException::porque('No puedes bloquear una fecha pasada.');
        }

        $motivo = trim($motivo);
        if ($motivo === '') {
            throw ReservaInvalidaException::porque('Debes indicar el motivo del bloqueo.');
        }

        if (mb_strlen($motivo) > 200) {
            throw ReservaInvalidaException::porque('El motivo no puede superar los 200 caracteres.');
        }

        if ($this->reservas->existeReservaActiva($espacioId, $fecha)) {
            throw ReservaNoDisponibleException::porqueElDiaEstaOcupado();
        }

        if ($this->reservas->existeBloqueoActivo($espacioId, $fecha)) {
            throw ReservaInvalidaException::porque('Ese día ya está bloqueado.');
        }

        return $this->reservas->crearBloqueo([
            'proyecto_id' => $proyectoId,
            'instalacion_extra_id' => $espacioId,
            'fecha' => $fecha,
            'motivo' => $motivo,
            'activo' => true,
            'creado_por' => $usuarioId,
        ]);
    }
}
