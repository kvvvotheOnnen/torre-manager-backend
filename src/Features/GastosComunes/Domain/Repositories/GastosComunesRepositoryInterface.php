<?php

namespace Features\GastosComunes\Domain\Repositories;

use Features\GastosComunes\Domain\Entities\BoletaGastoComun;
use Features\GastosComunes\Domain\Entities\CambioGastoComun;
use Features\GastosComunes\Domain\Entities\ConfiguracionGastoComun;
use Features\GastosComunes\Domain\Entities\MetricasGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\UnidadCalculoGastoComun;

interface GastosComunesRepositoryInterface
{
    public function obtenerConfiguracion(string $proyectoId): ConfiguracionGastoComun;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function guardarConfiguracion(string $proyectoId, string $usuarioId, array $datos): ConfiguracionGastoComun;

    public function obtenerPeriodo(string $proyectoId, string $periodo): PeriodoGastoComun;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function guardarPeriodo(string $proyectoId, string $periodo, string $usuarioId, array $datos): PeriodoGastoComun;

    /** @return UnidadCalculoGastoComun[] */
    public function listarUnidadesParaGeneracion(string $proyectoId): array;

    /**
     * @param  array<int, array<string, mixed>>  $boletas
     * @param  array<string, mixed>  $tasas
     */
    public function generarBoletas(
        string $proyectoId,
        string $periodo,
        array $boletas,
        ?string $usuarioId,
        array $tasas,
    ): PeriodoGastoComun;

    /** @return CambioGastoComun[] */
    public function listarHistorial(string $proyectoId, int $limite = 100): array;

    /** @return BoletaGastoComun[] */
    public function listarBoletasDeUsuario(string $usuarioId, string $proyectoId): array;

    public function obtenerMetricas(
        string $proyectoId,
        ?string $periodo = null,
        int $limiteSerie = 6,
    ): MetricasGastoComun;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function registrarCambio(
        string $proyectoId,
        ?string $usuarioId,
        string $tipo,
        string $resumen,
        array $datos,
    ): void;
}
