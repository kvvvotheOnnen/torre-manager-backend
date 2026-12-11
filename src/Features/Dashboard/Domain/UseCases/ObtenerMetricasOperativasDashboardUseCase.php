<?php

namespace Features\Dashboard\Domain\UseCases;

use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;
use Features\ControlAcceso\Domain\Services\VigenciaVisitaService;
use Features\Dashboard\Domain\Contracts\AutorizadorCapacidades;
use Features\Dashboard\Domain\Contracts\VerificadorModulo;
use Features\Dashboard\Domain\Entities\MetricasControlAccesoDashboard;
use Features\Dashboard\Domain\Entities\MetricasGastosComunesDashboard;
use Features\Dashboard\Domain\Entities\MetricasOperativasDashboard;
use Features\Dashboard\Domain\Entities\MetricasRecaudacionDashboard;
use Features\Dashboard\Domain\Entities\MetricasRecaudacionReservasDashboard;
use Features\Dashboard\Domain\Entities\MetricasUnidadesDashboard;
use Features\Dashboard\Domain\Entities\MetricasVotacionesDashboard;
use Features\Dashboard\Domain\Repositories\DashboardRepositoryInterface;
use Features\GastosComunes\Domain\Repositories\GastosComunesRepositoryInterface;
use Features\Marketplace\Domain\Repositories\MarketplaceRepositoryInterface;
use Features\Paqueteria\Domain\Repositories\PaqueteriaRepositoryInterface;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Features\SolicitudesResidente\Domain\Repositories\SolicitudResidenteRepositoryInterface;
use Features\Votaciones\Domain\Repositories\VotacionesRepositoryInterface;

final class ObtenerMetricasOperativasDashboardUseCase
{
    public function __construct(
        private readonly DashboardRepositoryInterface $dashboard,
        private readonly AutorizadorCapacidades $autorizador,
        private readonly VerificadorModulo $modulos,
        private readonly GastosComunesRepositoryInterface $gastosComunes,
        private readonly VotacionesRepositoryInterface $votaciones,
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly ReservasRepositoryInterface $reservas,
        private readonly PaqueteriaRepositoryInterface $paqueteria,
        private readonly MarketplaceRepositoryInterface $marketplace,
        private readonly SolicitudResidenteRepositoryInterface $solicitudesResidente,
        private readonly ControlAccesoRepositoryInterface $controlAcceso,
        private readonly VigenciaVisitaService $vigencias,
    ) {}

    public function execute(string $usuarioId, string $proyectoId): MetricasOperativasDashboard
    {
        $proyecto = $this->dashboard->obtenerProyectoDelUsuario($usuarioId, $proyectoId);
        $proyectoActivoId = $proyecto->id();

        $gastosComunes = null;
        if ($this->puedeVer($usuarioId, $proyectoActivoId, 'gastos.ver_metricas', 'gastos_comunes')) {
            $metricas = $this->gastosComunes->obtenerMetricas($proyectoActivoId);
            $gastosComunes = new MetricasGastosComunesDashboard(
                periodo: $metricas->periodoSeleccionado(),
                periodoNombre: $metricas->periodoNombre(),
                totalUnidades: $metricas->totalUnidades(),
                unidadesPagadas: $metricas->unidadesPagadas(),
                porcentajePagado: $metricas->porcentajePagado(),
                montoRecaudado: $metricas->montoRecaudado(),
                montoEmitido: $metricas->montoEmitido(),
                montoGastosOrdinarios: $metricas->montoGastosOrdinarios(),
                recaudacion: array_map(
                    static fn ($punto): MetricasRecaudacionDashboard => new MetricasRecaudacionDashboard(
                        periodo: $punto->periodo(),
                        nombre: $punto->nombre(),
                        montoRecaudado: $punto->montoRecaudado(),
                        unidadesPagadas: $punto->unidadesPagadas(),
                        totalUnidades: $punto->totalUnidades(),
                    ),
                    $metricas->recaudacion(),
                ),
            );
        }

        $votaciones = null;
        if ($this->puedeVer($usuarioId, $proyectoActivoId, 'votaciones.ver', 'votaciones')) {
            $resumen = $this->votaciones->obtenerResumen($proyectoActivoId);
            $votaciones = new MetricasVotacionesDashboard(
                activas: $resumen->activas(),
                programadas: $resumen->programadas(),
                cerradas: $resumen->cerradas(),
                totalVotos: $resumen->totalVotos(),
            );
        }

        $unidades = null;
        if ($this->autorizador->puede($usuarioId, $proyectoActivoId, 'residentes.gestionar')) {
            $resumen = $this->vinculos->obtenerResumenUnidadesActivas($proyectoActivoId);
            $unidades = new MetricasUnidadesDashboard(
                total: $resumen->total(),
                conResidentes: $resumen->conResidentes(),
                sinResidentes: $resumen->sinResidentes(),
            );
        }

        $reservasPendientes = $this->puedeVer(
            $usuarioId,
            $proyectoActivoId,
            'reservas.gestionar',
            'instalaciones_extra',
        ) ? $this->reservas->contarPendientes($proyectoActivoId) : null;

        $recaudacionReservas = null;
        if ($this->puedeVer($usuarioId, $proyectoActivoId, 'reservas.ver_recaudacion', 'instalaciones_extra')) {
            $resumen = $this->reservas->resumenRecaudacionMesEnCurso($proyectoActivoId);
            $recaudacionReservas = new MetricasRecaudacionReservasDashboard(
                periodo: $resumen->periodo(),
                periodoNombre: $resumen->periodoNombre(),
                montoRecaudado: $resumen->montoRecaudado(),
                pagos: $resumen->pagos(),
            );
        }

        $paquetesPendientes = $this->puedeVer(
            $usuarioId,
            $proyectoActivoId,
            'paqueteria.ver',
            'paqueteria',
        ) ? $this->paqueteria->contarPendientes($proyectoActivoId) : null;

        $publicacionesPendientes = $this->puedeVer(
            $usuarioId,
            $proyectoActivoId,
            'marketplace.aprobar',
            'marketplace',
        ) ? $this->marketplace->contarPendientes($proyectoActivoId) : null;

        $publicacionesDisponibles = $this->puedeVer(
            $usuarioId,
            $proyectoActivoId,
            'marketplace.ver',
            'marketplace',
        ) ? $this->marketplace->contarDisponibles($proyectoActivoId) : null;

        $solicitudesResidentesPendientes = $this->puedeVer(
            $usuarioId,
            $proyectoActivoId,
            'residentes.gestionar',
            'solicitudes_residente',
        ) ? $this->solicitudesResidente->contarPendientes($proyectoActivoId) : null;

        $controlAcceso = null;
        if ($this->puedeVer($usuarioId, $proyectoActivoId, 'control_acceso.bitacora', 'control_acceso')) {
            $configuracion = $this->controlAcceso->obtenerConfiguracion($proyectoActivoId);
            $hoy = $this->vigencias->hoy($configuracion);

            $controlAcceso = new MetricasControlAccesoDashboard(
                visitasEsperadasHoy: $this->controlAcceso->contarVisitasEsperadasParaFecha(
                    $proyectoActivoId,
                    $hoy,
                ),
                accesosAbiertos: $this->controlAcceso->contarAccesosAbiertos($proyectoActivoId),
            );
        }

        return new MetricasOperativasDashboard(
            gastosComunes: $gastosComunes,
            votaciones: $votaciones,
            unidades: $unidades,
            reservasPendientes: $reservasPendientes,
            paquetesPendientes: $paquetesPendientes,
            publicacionesPendientes: $publicacionesPendientes,
            publicacionesDisponibles: $publicacionesDisponibles,
            solicitudesResidentesPendientes: $solicitudesResidentesPendientes,
            controlAcceso: $controlAcceso,
            recaudacionReservas: $recaudacionReservas,
        );
    }

    private function puedeVer(
        string $usuarioId,
        string $proyectoId,
        string $capacidad,
        string $modulo,
    ): bool {
        return $this->autorizador->puede($usuarioId, $proyectoId, $capacidad)
            && $this->modulos->estaHabilitado($usuarioId, $proyectoId, $modulo);
    }
}
