<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\Reportes\Domain\Entities\HistorialSolicitudesResidenteGuardado;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;
use Features\Reportes\Domain\UseCases\DescargarHistorialSolicitudesResidenteUseCase;
use Features\Reportes\Domain\UseCases\ListarHistorialSolicitudesResidenteUseCase;
use Features\Reportes\Domain\UseCases\RecuperarHistorialSolicitudesResidenteUseCase;
use Features\Reportes\Domain\UseCases\VistaPreviaHistorialSolicitudesResidenteUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Historial de solicitudes de residente: PDF diarios y mensuales guardados, recuperación de
 * períodos ya terminados y vista previa parcial del día en curso.
 */
final class HistorialSolicitudesResidenteController extends Controller
{
    public function __construct(
        private readonly ListarHistorialSolicitudesResidenteUseCase $listar,
        private readonly DescargarHistorialSolicitudesResidenteUseCase $descargar,
        private readonly RecuperarHistorialSolicitudesResidenteUseCase $recuperar,
        private readonly VistaPreviaHistorialSolicitudesResidenteUseCase $vistaPrevia,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->sinProyecto();
        }

        $tipo = $request->query('tipo');
        $tipo = in_array($tipo, [PeriodoPagos::DIARIO, PeriodoPagos::MENSUAL], true) ? $tipo : null;

        return response()->json([
            'reportes' => array_map(
                fn (HistorialSolicitudesResidenteGuardado $reporte): array => $this->serializar($reporte),
                $this->listar->execute($proyectoId, $this->prefijo(), $tipo),
            ),
        ]);
    }

    public function descargar(Request $request, string $tipo, string $clave): Response
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->sinProyecto();
        }

        $pdf = $this->claveValida($tipo, $clave)
            ? $this->descargar->execute($proyectoId, $tipo, $clave, $this->prefijo())
            : null;

        if ($pdf === null) {
            return response()->json(['message' => 'El reporte no existe.'], 404);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="historial_solicitudes_residente_'.$tipo.'_'.$clave.'.pdf"',
        ]);
    }

    public function recuperar(Request $request, string $tipo, string $clave): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->sinProyecto();
        }

        try {
            $reporte = $this->recuperar->execute(
                $proyectoId,
                $tipo,
                $clave,
                $this->zona(),
                $this->prefijo(),
                now()->toDateTimeImmutable(),
            );
        } catch (PeriodoReporteInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (\Throwable $exception) {
            Log::error('No se pudo recuperar el historial de solicitudes de residente.', [
                'proyecto_id' => $proyectoId,
                'tipo' => $tipo,
                'clave' => $clave,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'No se pudo generar el reporte.'], 500);
        }

        return response()->json(['reporte' => $this->serializar($reporte)]);
    }

    public function vistaPrevia(Request $request): Response
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->sinProyecto();
        }

        try {
            $resultado = $this->vistaPrevia->execute($proyectoId, $this->zona(), now()->toDateTimeImmutable());
        } catch (\Throwable $exception) {
            Log::error('No se pudo generar la vista previa del historial de solicitudes de residente.', [
                'proyecto_id' => $proyectoId,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'No se pudo generar la vista previa.'], 500);
        }

        return response($resultado['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="historial_solicitudes_residente_parcial_'.$resultado['fecha'].'.pdf"',
            'X-Reporte-Parcial' => '1',
        ]);
    }

    /** @return array<string, mixed> */
    private function serializar(HistorialSolicitudesResidenteGuardado $reporte): array
    {
        return [
            'tipo' => $reporte->tipo(),
            'clave' => $reporte->clave(),
            'tamano' => $reporte->tamano(),
            'generado_en' => $reporte->generadoEn(),
        ];
    }

    private function claveValida(string $tipo, string $clave): bool
    {
        return $tipo === PeriodoPagos::MENSUAL
            ? preg_match('/^\d{4}-\d{2}$/', $clave) === 1
            : preg_match('/^\d{4}-\d{2}-\d{2}$/', $clave) === 1;
    }

    private function proyectoId(Request $request): ?string
    {
        $proyectoId = $request->header('X-Proyecto-Id');

        return is_string($proyectoId) && $proyectoId !== '' ? $proyectoId : null;
    }

    private function sinProyecto(): JsonResponse
    {
        return response()->json(['message' => 'Debes indicar el proyecto activo.'], 422);
    }

    private function prefijo(): string
    {
        return (string) config('reportes.prefijo', 'reportes');
    }

    private function zona(): string
    {
        return (string) config('reportes.zona', 'America/Santiago');
    }
}
