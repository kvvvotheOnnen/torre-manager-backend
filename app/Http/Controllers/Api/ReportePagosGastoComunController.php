<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;
use Features\Reportes\Domain\UseCases\ExportarPagosGastoComunPdfUseCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exporta en PDF los pagos aprobados de gasto común de un período mensual,
 * definido por el día de corte del proyecto.
 */
final class ReportePagosGastoComunController extends Controller
{
    public function __construct(
        private readonly ExportarPagosGastoComunPdfUseCase $exportar,
    ) {}

    public function pdf(Request $request, string $periodo): Response
    {
        $proyectoId = $request->header('X-Proyecto-Id');

        if (! is_string($proyectoId) || $proyectoId === '') {
            return response()->json(['message' => 'Debes indicar el proyecto activo.'], 422);
        }

        try {
            $pdf = $this->exportar->execute(
                $proyectoId,
                $periodo,
                (string) config('reportes.zona', 'America/Santiago'),
            );
        } catch (PeriodoReporteInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (\Throwable $exception) {
            Log::error('No se pudo generar el reporte de pagos de gasto común.', [
                'proyecto_id' => $proyectoId,
                'periodo' => $periodo,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'No se pudo generar el reporte.'], 500);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="pagos-gastos-comunes-'.$periodo.'.pdf"',
        ]);
    }
}
