<?php

namespace Features\Reservas\Domain\Repositories;

use Features\Reservas\Domain\Entities\EspacioReservable;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\Reserva;

interface ReservasRepositoryInterface
{
    /** @return EspacioReservable[] */
    public function listarEspacios(string $proyectoId): array;

    public function obtenerEspacio(string $id, string $proyectoId): EspacioReservable;

    /** @return Reserva[] */
    public function reservasActivasDelMes(string $espacioId, string $fechaInicio, string $fechaFin): array;

    public function existeReservaActiva(string $espacioId, string $fecha): bool;

    /**
     * @return Reserva[]
     */
    public function listar(
        string $proyectoId,
        ?string $fecha = null,
        ?EstadoReserva $estado = null,
        ?string $espacioId = null,
    ): array;

    /** @return Reserva[] */
    public function listarDeUsuario(string $usuarioId, string $proyectoId): array;

    public function obtener(string $id, string $proyectoId): Reserva;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Reserva;

    /** @param array<string, mixed> $datos */
    public function actualizar(string $id, string $proyectoId, array $datos): Reserva;
}
