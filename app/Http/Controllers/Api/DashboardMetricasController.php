<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\Auth\Domain\Entities\Rol;
use Features\Dashboard\Domain\Entities\DeudaResidenteDashboard;
use Features\Dashboard\Domain\Entities\MetricasControlAccesoDashboard;
use Features\Dashboard\Domain\Entities\MetricasGastosComunesDashboard;
use Features\Dashboard\Domain\Entities\MetricasOperativasDashboard;
use Features\Dashboard\Domain\Entities\MetricasRecaudacionDashboard;
use Features\Dashboard\Domain\Entities\MetricasRecaudacionReservasDashboard;
use Features\Dashboard\Domain\Entities\MetricasUnidadesDashboard;
use Features\Dashboard\Domain\Entities\MetricasVotacionesDashboard;
use Features\Dashboard\Domain\Entities\NoticiaResumenDashboard;
use Features\Dashboard\Domain\Entities\ProximoGastoComunDashboard;
use Features\Dashboard\Domain\Entities\ResumenResidenteDashboard;
use Features\Dashboard\Domain\Entities\VotacionResumenDashboard;
use Features\Dashboard\Domain\Exceptions\ProyectoNoDisponibleException;
use Features\Dashboard\Domain\UseCases\ObtenerMetricasOperativasDashboardUseCase;
use Features\Dashboard\Domain\UseCases\ObtenerResumenResidenteDashboardUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DashboardMetricasController extends Controller
{
    public function operativas(
        Request $request,
        ObtenerMetricasOperativasDashboardUseCase $casoDeUso,
    ): JsonResponse {
        if ($request->user()->rol === Rol::Superadmin->value) {
            return response()->json([
                'message' => 'Las métricas operativas no están disponibles para superadmin.',
            ], 403);
        }

        $proyectoId = $request->header('X-Proyecto-Id') ?? $request->input('proyecto_id');

        if ($proyectoId === null || $proyectoId === '') {
            return response()->json(['message' => 'Proyecto no encontrado.'], 404);
        }

        try {
            $metricas = $casoDeUso->execute(
                (string) $request->user()->getAuthIdentifier(),
                (string) $proyectoId,
            );
        } catch (ProyectoNoDisponibleException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json($this->serializar($metricas));
    }

    public function residente(
        Request $request,
        ObtenerResumenResidenteDashboardUseCase $casoDeUso,
    ): JsonResponse {
        if ($request->user()->rol === Rol::Superadmin->value) {
            return response()->json([
                'message' => 'El resumen de residente no está disponible para superadmin.',
            ], 403);
        }

        $proyectoId = $request->header('X-Proyecto-Id') ?? $request->input('proyecto_id');

        if ($proyectoId === null || $proyectoId === '') {
            return response()->json(['message' => 'Proyecto no encontrado.'], 404);
        }

        try {
            $resumen = $casoDeUso->execute(
                (string) $request->user()->getAuthIdentifier(),
                (string) $proyectoId,
            );
        } catch (ProyectoNoDisponibleException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json($this->serializarResumenResidente($resumen));
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(MetricasOperativasDashboard $metricas): array
    {
        return [
            'gastos_comunes' => $this->serializarGastosComunes($metricas->gastosComunes()),
            'votaciones' => $this->serializarVotaciones($metricas->votaciones()),
            'unidades' => $this->serializarUnidades($metricas->unidades()),
            'reservas_pendientes' => $metricas->reservasPendientes(),
            'paquetes_pendientes' => $metricas->paquetesPendientes(),
            'publicaciones_pendientes' => $metricas->publicacionesPendientes(),
            'publicaciones_disponibles' => $metricas->publicacionesDisponibles(),
            'solicitudes_residentes_pendientes' => $metricas->solicitudesResidentesPendientes(),
            'control_acceso' => $this->serializarControlAcceso($metricas->controlAcceso()),
            'recaudacion_reservas' => $this->serializarRecaudacionReservas($metricas->recaudacionReservas()),
        ];
    }

    /**
     * @return array{periodo: string, periodo_nombre: string, monto_recaudado: int, pagos: int}|null
     */
    private function serializarRecaudacionReservas(?MetricasRecaudacionReservasDashboard $metricas): ?array
    {
        if ($metricas === null) {
            return null;
        }

        return [
            'periodo' => $metricas->periodo(),
            'periodo_nombre' => $metricas->periodoNombre(),
            'monto_recaudado' => $metricas->montoRecaudado(),
            'pagos' => $metricas->pagos(),
        ];
    }

    /**
     * @return array<string, int>|null
     */
    private function serializarControlAcceso(?MetricasControlAccesoDashboard $metricas): ?array
    {
        if ($metricas === null) {
            return null;
        }

        return [
            'visitas_esperadas_hoy' => $metricas->visitasEsperadasHoy(),
            'accesos_abiertos' => $metricas->accesosAbiertos(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function serializarGastosComunes(?MetricasGastosComunesDashboard $metricas): ?array
    {
        if ($metricas === null) {
            return null;
        }

        return [
            'periodo' => $metricas->periodo(),
            'periodo_nombre' => $metricas->periodoNombre(),
            'total_unidades' => $metricas->totalUnidades(),
            'unidades_pagadas' => $metricas->unidadesPagadas(),
            'porcentaje_pagado' => $metricas->porcentajePagado(),
            'monto_recaudado' => $metricas->montoRecaudado(),
            'monto_emitido' => $metricas->montoEmitido(),
            'monto_gastos_ordinarios' => $metricas->montoGastosOrdinarios(),
            'recaudacion' => array_map(
                static fn (MetricasRecaudacionDashboard $punto): array => [
                    'periodo' => $punto->periodo(),
                    'nombre' => $punto->nombre(),
                    'monto_recaudado' => $punto->montoRecaudado(),
                    'unidades_pagadas' => $punto->unidadesPagadas(),
                    'total_unidades' => $punto->totalUnidades(),
                ],
                $metricas->recaudacion(),
            ),
        ];
    }

    /**
     * @return array<string, int>|null
     */
    private function serializarVotaciones(?MetricasVotacionesDashboard $metricas): ?array
    {
        if ($metricas === null) {
            return null;
        }

        return [
            'activas' => $metricas->activas(),
            'programadas' => $metricas->programadas(),
            'cerradas' => $metricas->cerradas(),
            'total_votos' => $metricas->totalVotos(),
        ];
    }

    /**
     * @return array<string, int>|null
     */
    private function serializarUnidades(?MetricasUnidadesDashboard $metricas): ?array
    {
        if ($metricas === null) {
            return null;
        }

        return [
            'total' => $metricas->total(),
            'con_residentes' => $metricas->conResidentes(),
            'sin_residentes' => $metricas->sinResidentes(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarResumenResidente(ResumenResidenteDashboard $resumen): array
    {
        return [
            'deudas_pendientes' => $this->serializarDeudas($resumen->deudas()),
            'proximo_gasto_comun' => $this->serializarProximoGasto($resumen->proximoGastoComun()),
            'noticias' => array_map(
                static fn (NoticiaResumenDashboard $noticia): array => [
                    'id' => $noticia->id(),
                    'titulo' => $noticia->titulo(),
                    'creado_en' => $noticia->creadoEn(),
                ],
                $resumen->noticias(),
            ),
            'votaciones' => array_map(
                static fn (VotacionResumenDashboard $votacion): array => [
                    'id' => $votacion->id(),
                    'titulo' => $votacion->titulo(),
                    'fecha_fin' => $votacion->fechaFin(),
                    'estado_visual' => $votacion->estadoVisual()->value,
                    'dias_restantes' => $votacion->diasRestantes(),
                ],
                $resumen->votaciones(),
            ),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function serializarDeudas(?DeudaResidenteDashboard $deudas): ?array
    {
        if ($deudas === null) {
            return null;
        }

        return [
            'total_pendiente' => $deudas->totalPendiente(),
            'tiene_deuda' => $deudas->tieneDeuda(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function serializarProximoGasto(?ProximoGastoComunDashboard $gasto): ?array
    {
        if ($gasto === null) {
            return null;
        }

        return [
            'periodo' => $gasto->periodo(),
            'periodo_nombre' => $gasto->periodoNombre(),
            'fecha_generacion' => $gasto->fechaGeneracion(),
            'monto' => $gasto->monto(),
        ];
    }
}
