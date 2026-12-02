<?php

namespace Features\Reservas\Domain\UseCases;

use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Entities\TerminosReserva;
use Features\Reservas\Domain\Events\ReservaSolicitada;
use Features\Reservas\Domain\Exceptions\AccionReservaNoPermitidaException;
use Features\Reservas\Domain\Exceptions\ReservaInvalidaException;
use Features\Reservas\Domain\Exceptions\ReservaNoDisponibleException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Features\Reservas\Domain\Services\ValidarFechaReservaService;
use Illuminate\Support\Facades\Event;

final class CrearReservaUseCase
{
    public function __construct(
        private readonly ReservasRepositoryInterface $reservas,
        private readonly ValidarFechaReservaService $fechas,
        private readonly VinculoUnidadRepositoryInterface $vinculos,
    ) {}

    public function execute(
        string $proyectoId,
        string $usuarioId,
        string $espacioId,
        string $unidadPrincipalId,
        string $fecha,
        int $cantidadPersonas,
        string $motivo,
        string $nombreResponsable,
        bool $aceptaTerminos,
    ): Reserva {
        $espacio = $this->reservas->obtenerEspacio($espacioId, $proyectoId);

        if (! $espacio->reservable()) {
            throw ReservaInvalidaException::porque('Este espacio no está disponible para reservas.');
        }

        $this->fechas->validar($fecha, $espacio);

        if ($cantidadPersonas < 1 || $cantidadPersonas > max(1, $espacio->capacidad())) {
            throw ReservaInvalidaException::porque(
                'La cantidad de personas debe estar entre 1 y '.max(1, $espacio->capacidad()).'.'
            );
        }

        $motivo = trim($motivo);
        $nombreResponsable = trim($nombreResponsable);

        if ($motivo === '') {
            throw ReservaInvalidaException::porque('Debes indicar el motivo de la reserva.');
        }

        if ($nombreResponsable === '') {
            throw ReservaInvalidaException::porque('Debes indicar el nombre del responsable.');
        }

        if (! $aceptaTerminos) {
            throw ReservaInvalidaException::porque('Debes aceptar los términos y condiciones.');
        }

        if (! $this->vinculos->unidadPerteneceAProyecto($unidadPrincipalId, $proyectoId)
            || (! $this->vinculos->esPropietarioActual($unidadPrincipalId, $usuarioId)
                && ! $this->vinculos->esOcupanteActual($unidadPrincipalId, $usuarioId))) {
            throw AccionReservaNoPermitidaException::porqueNoHabitaLaUnidad();
        }

        if ($this->reservas->existeReservaActiva($espacioId, $fecha)) {
            throw ReservaNoDisponibleException::porqueElDiaEstaOcupado();
        }

        $estado = $espacio->requiereAprobacion()
            ? EstadoReserva::Pendiente
            : EstadoReserva::Aprobada;

        $reserva = $this->reservas->crear([
            'proyecto_id' => $proyectoId,
            'instalacion_extra_id' => $espacioId,
            'unidad_principal_id' => $unidadPrincipalId,
            'usuario_id' => $usuarioId,
            'fecha' => $fecha,
            'cantidad_personas' => $cantidadPersonas,
            'motivo' => $motivo,
            'nombre_responsable' => $nombreResponsable,
            'acepta_terminos' => true,
            'terminos_version' => TerminosReserva::VERSION,
            'estado' => $estado->value,
            'decidido_en' => $estado === EstadoReserva::Aprobada ? now() : null,
        ]);

        if ($estado === EstadoReserva::Pendiente) {
            Event::dispatch(new ReservaSolicitada(
                reservaId: $reserva->id(),
                proyectoId: $reserva->proyectoId(),
                espacioNombre: $reserva->espacioNombre(),
                usuarioId: $reserva->usuarioId(),
                solicitanteNombre: $reserva->solicitanteNombre(),
                unidadIdentificador: $reserva->unidadIdentificador(),
                fecha: $reserva->fecha(),
                motivo: $reserva->motivo(),
            ));
        }

        return $reserva;
    }
}
