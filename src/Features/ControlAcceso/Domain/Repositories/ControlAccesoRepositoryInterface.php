<?php

namespace Features\ControlAcceso\Domain\Repositories;

use Features\ControlAcceso\Domain\Entities\ConfiguracionControlAcceso;
use Features\ControlAcceso\Domain\Entities\Estacionamiento;
use Features\ControlAcceso\Domain\Entities\RegistroAcceso;
use Features\ControlAcceso\Domain\Entities\RegistroVehiculo;
use Features\ControlAcceso\Domain\Entities\Visita;

interface ControlAccesoRepositoryInterface
{
    /** @return Visita[] */
    public function listarVisitasDeUsuario(string $usuarioId, string $proyectoId): array;

    /** @return Visita[] */
    public function listarVisitasPorFecha(string $proyectoId, string $fecha): array;

    public function contarVisitasEsperadasParaFecha(string $proyectoId, string $fecha): int;

    public function contarAccesosAbiertos(string $proyectoId): int;

    /** @return Visita[] */
    public function listarVisitasPasadas(string $proyectoId, string $fechaHoy): array;

    public function obtenerVisita(string $id, string $proyectoId): ?Visita;

    /** @param array<string, mixed> $datos */
    public function crearVisita(array $datos): Visita;

    /** @param array<string, mixed> $datos */
    public function actualizarVisita(string $id, string $proyectoId, array $datos): Visita;

    /** @param array<string, mixed> $datos */
    public function crearAcceso(array $datos): RegistroAcceso;

    public function obtenerAcceso(string $id, string $proyectoId): ?RegistroAcceso;

    public function obtenerEntradaAbiertaDeVisita(string $visitaId): ?RegistroAcceso;

    /**
     * @param  array{fecha?: string|null, tipo_persona?: string|null, tipo_movimiento?: string|null, unidad_principal_id?: string|null, patente?: string|null, solo_abiertos?: bool}  $filtros
     * @return RegistroAcceso[]
     */
    public function listarBitacora(string $proyectoId, array $filtros): array;

    /** @param array<string, mixed> $datos */
    public function crearVehiculo(array $datos): RegistroVehiculo;

    public function obtenerVehiculo(string $id, string $proyectoId): ?RegistroVehiculo;

    public function cerrarVehiculo(string $id, string $salidaEn): void;

    /** @return Estacionamiento[] */
    public function listarEstacionamientos(string $proyectoId): array;

    /** @return Estacionamiento[] */
    public function listarEstacionamientosDeUnidad(string $proyectoId, string $unidadPrincipalId): array;

    /**
     * @param  string[]  $unidadIds
     * @return array<string, Estacionamiento[]>
     */
    public function estacionamientosPorUnidades(string $proyectoId, array $unidadIds): array;

    public function obtenerConfiguracion(string $proyectoId): ConfiguracionControlAcceso;

    public function guardarConfiguracion(string $proyectoId, string $horaLimite, int $minutosTolerancia): ConfiguracionControlAcceso;
}
