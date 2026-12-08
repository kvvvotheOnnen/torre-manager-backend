<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\Auth\Domain\Entities\Rol;
use Features\Dashboard\Domain\Entities\MetricasGastosComunesDashboard;
use Features\Dashboard\Domain\Entities\MetricasOperativasDashboard;
use Features\Dashboard\Domain\Entities\MetricasUnidadesDashboard;
use Features\Dashboard\Domain\Entities\MetricasVotacionesDashboard;
use Features\Dashboard\Domain\Exceptions\ProyectoNoDisponibleException;
use Features\Dashboard\Domain\UseCases\ObtenerMetricasOperativasDashboardUseCase;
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
}
