<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReportePagosGuardado;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;
use Features\Reportes\Domain\Exceptions\ReportePagosNoEncontradoException;
use Features\Reportes\Domain\UseCases\DescargarReportePagosGastoComunUseCase;
use Features\Reportes\Domain\UseCases\ListarReportesPagosGastoComunUseCase;
use Features\Reportes\Domain\UseCases\ObtenerReportePagosGastoComunUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF de pagos de gasto común: un mes cerrado se recupera desde el PDF
 * guardado; el mes en curso se entrega como vista previa parcial.
 */
final class ReportePagosGastoComunController extends Controller
{
    public function __construct(
        private readonly ObtenerReportePagosGastoComunUseCase $obtener,
        private readonly ListarReportesPagosGastoComunUseCase $listar,
        private readonly DescargarReportePagosGastoComunUseCase $descargar,
    ) {}

    /** PDF de pagos guardados automáticamente (diarios y mensuales). */
    public function guardados(Request $request): JsonResponse
    {
        $proyectoId = $request->header('X-Proyecto-Id');

        if (! is_string($proyectoId) || $proyectoId === '') {
            return response()->json(['message' => 'Debes indicar el proyecto activo.'], 422);
        }

        $reportes = $this->listar->execute($proyectoId, $this->prefijo());

        return response()->json([
            'reportes' => array_map(static fn (ReportePagosGuardado $reporte): array => [
                'tipo' => $reporte->tipo(),
                'clave' => $reporte->clave(),
                'tamano' => $reporte->tamano(),
                'generado_en' => $reporte->generadoEn(),
            ], $reportes),
        ]);
    }

    public function descargarGuardado(Request $request, string $tipo, string $clave): Response
    {
        $proyectoId = $request->header('X-Proyecto-Id');

        if (! is_string($proyectoId) || $proyectoId === '') {
            return response()->json(['message' => 'Debes indicar el proyecto activo.'], 422);
        }

        $formatoValido = $tipo === PeriodoPagos::MENSUAL
            ? preg_match('/^\d{4}-\d{2}$/', $clave) === 1
            : preg_match('/^\d{4}-\d{2}-\d{2}$/', $clave) === 1;

        $pdf = $formatoValido
            ? $this->descargar->execute($proyectoId, $tipo, $clave, $this->prefijo())
            : null;

        if ($pdf === null) {
            return response()->json(['message' => 'El reporte no existe.'], 404);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="pagos-gastos-comunes-'.$tipo.'-'.$clave.'.pdf"',
        ]);
    }

    private function prefijo(): string
    {
        return (string) config('reportes.prefijo', 'reportes');
    }

    public function pdf(Request $request, string $periodo): Response
    {
        $proyectoId = $request->header('X-Proyecto-Id');

        if (! is_string($proyectoId) || $proyectoId === '') {
            return response()->json(['message' => 'Debes indicar el proyecto activo.'], 422);
        }

        try {
            $resultado = $this->obtener->execute(
                $proyectoId,
                $periodo,
                (string) config('reportes.zona', 'America/Santiago'),
                $this->prefijo(),
                now()->toDateTimeImmutable(),
            );
        } catch (PeriodoReporteInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (ReportePagosNoEncontradoException) {
            return response()->json(['message' => 'No existe un reporte guardado para este período.'], 404);
        } catch (\Throwable $exception) {
            Log::error('No se pudo generar el reporte de pagos de gasto común.', [
                'proyecto_id' => $proyectoId,
                'periodo' => $periodo,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'No se pudo generar el reporte.'], 500);
        }

        $sufijo = $resultado['parcial'] ? '-parcial' : '';

        return response($resultado['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="pagos-gastos-comunes-'.$periodo.$sufijo.'.pdf"',
            'X-Reporte-Parcial' => $resultado['parcial'] ? '1' : '0',
        ]);
    }
}
