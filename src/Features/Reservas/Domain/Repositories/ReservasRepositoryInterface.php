<?php

namespace Features\Reservas\Domain\Repositories;

use Features\Pagos\Domain\Entities\ResultadoTransaccionWebpay;
use Features\Reservas\Domain\Entities\BloqueoReserva;
use Features\Reservas\Domain\Entities\EspacioReservable;
use Features\Reservas\Domain\Entities\EstadoPagoReserva;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\PagoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Entities\ResumenRecaudacionReservas;

interface ReservasRepositoryInterface
{
    /** @return EspacioReservable[] */
    public function listarEspacios(string $proyectoId): array;

    public function obtenerEspacio(string $id, string $proyectoId): EspacioReservable;

    public function actualizarPrecioReferencia(
        string $espacioId,
        string $proyectoId,
        int $precioReferencia,
    ): EspacioReservable;

    public function obtenerReservaPagable(
        string $id,
        string $proyectoId,
        string $usuarioId,
    ): Reserva;

    public function crearPagoIniciado(
        string $reservaId,
        string $proyectoId,
        string $usuarioId,
        string $buyOrder,
        string $sessionId,
        int $monto,
    ): PagoReserva;

    public function actualizarPagoToken(string $pagoId, string $token, string $urlWebpay): void;

    public function obtenerPagoPorToken(string $token): ?PagoReserva;

    public function obtenerUrlWebpayPorToken(string $token): ?string;

    public function marcarPagoAprobado(
        string $pagoId,
        ResultadoTransaccionWebpay $resultado,
    ): PagoReserva;

    public function marcarPagoFallido(
        string $pagoId,
        EstadoPagoReserva $estado,
        ?ResultadoTransaccionWebpay $resultado = null,
    ): PagoReserva;

    /**
     * Marca como expiradas las reservas aprobadas con pago pendiente o
     * rechazado cuyo plazo ya venció, liberando el día.
     *
     * @return Reserva[] Reservas que pasaron a estado expirada.
     */
    public function expirarPagosVencidos(string $ahora): array;

    /** @return Reserva[] */
    public function reservasActivasDelMes(string $espacioId, string $fechaInicio, string $fechaFin): array;

    public function existeReservaActiva(string $espacioId, string $fecha): bool;

    /** @return BloqueoReserva[] */
    public function bloqueosActivosDelMes(
        string $espacioId,
        string $fechaInicio,
        string $fechaFin,
    ): array;

    public function existeBloqueoActivo(string $espacioId, string $fecha): bool;

    /** @param array<string, mixed> $datos */
    public function crearBloqueo(array $datos): BloqueoReserva;

    public function obtenerBloqueoActivo(string $id, string $proyectoId): BloqueoReserva;

    public function desbloquearBloqueo(
        string $id,
        string $proyectoId,
        string $usuarioId,
    ): BloqueoReserva;

    /** @return BloqueoReserva[] */
    public function listarBloqueos(
        string $proyectoId,
        ?string $espacioId = null,
        ?bool $activo = null,
    ): array;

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

    public function contarPendientes(string $proyectoId): int;

    /** Pagos de reservas aprobados durante el mes calendario en curso del proyecto. */
    public function resumenRecaudacionMesEnCurso(string $proyectoId): ResumenRecaudacionReservas;

    /**
     * Reasigna las reservas activas futuras de un usuario desde una unidad
     * de origen a una unidad de destino.
     *
     * @return string[] IDs de reservas reasignadas
     */
    public function reasignarUnidadDeReservasFuturas(
        string $proyectoId,
        string $usuarioId,
        string $unidadOrigenId,
        string $unidadDestinoId,
        string $fechaCorte,
    ): array;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Reserva;

    /** @param array<string, mixed> $datos */
    public function actualizar(string $id, string $proyectoId, array $datos): Reserva;
}
