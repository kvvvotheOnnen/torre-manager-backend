<?php

namespace Features\GastosComunes\Domain\Repositories;

use Features\GastosComunes\Domain\Entities\BoletaGastoComun;
use Features\GastosComunes\Domain\Entities\CambioGastoComun;
use Features\GastosComunes\Domain\Entities\ConfiguracionGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoCuentaGastoComun;
use Features\GastosComunes\Domain\Entities\EstadoPagoGastoComun;
use Features\GastosComunes\Domain\Entities\MetricasGastoComun;
use Features\GastosComunes\Domain\Entities\MultaGastoComun;
use Features\GastosComunes\Domain\Entities\PagoGastoComun;
use Features\GastosComunes\Domain\Entities\PeriodoGastoComun;
use Features\GastosComunes\Domain\Entities\UnidadCalculoGastoComun;
use Features\GastosComunes\Domain\Entities\UnidadMulta;
use Features\Pagos\Domain\Entities\ResultadoTransaccionWebpay;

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

    /** @return array<string, MultaGastoComun[]> */
    public function listarMultasPendientesPorUnidad(string $proyectoId): array;

    /** @return UnidadMulta[] */
    public function listarUnidadesParaMulta(string $proyectoId, ?string $busqueda = null): array;

    /** @return MultaGastoComun[] */
    public function listarMultas(string $proyectoId): array;

    /** @return MultaGastoComun[] */
    public function listarHistorialMultas(string $proyectoId, int $limite = 200): array;

    public function obtenerMulta(string $proyectoId, string $multaId): MultaGastoComun;

    public function crearMulta(
        string $proyectoId,
        string $usuarioId,
        string $unidadPrincipalId,
        int $monto,
        string $motivo,
    ): MultaGastoComun;

    public function eliminarMulta(string $proyectoId, string $usuarioId, string $multaId): void;

    /**
     * @return array{multa_ids: string[], monto: int, obligatorias: bool}
     */
    public function obtenerMultasPagablesDeBoleta(string $boletaId): array;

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

    public function obtenerBoletaPagable(
        string $boletaId,
        string $proyectoId,
        string $usuarioId,
    ): BoletaGastoComun;

    public function crearPagoIniciado(
        string $boletaId,
        string $proyectoId,
        string $usuarioId,
        string $buyOrder,
        string $sessionId,
        int $monto,
        bool $incluyeMultas = false,
        int $montoMultas = 0,
        array $multaIds = [],
    ): PagoGastoComun;

    public function actualizarPagoToken(string $pagoId, string $token, string $urlWebpay): void;

    public function obtenerPagoPorToken(string $token): ?PagoGastoComun;

    public function obtenerUrlWebpayPorToken(string $token): ?string;

    public function marcarPagoAprobado(
        string $pagoId,
        ResultadoTransaccionWebpay $resultado,
    ): PagoGastoComun;

    public function marcarPagoFallido(
        string $pagoId,
        EstadoPagoGastoComun $estado,
        ?ResultadoTransaccionWebpay $resultado = null,
    ): PagoGastoComun;

    /** @return PagoGastoComun[] */
    public function listarPagosAdmin(
        string $proyectoId,
        ?string $periodo = null,
        ?string $estado = null,
    ): array;

    /** @return PagoGastoComun[] */
    public function listarPagosResidente(string $usuarioId, string $proyectoId): array;

    public function obtenerEstadoCuenta(string $usuarioId, string $proyectoId): EstadoCuentaGastoComun;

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
