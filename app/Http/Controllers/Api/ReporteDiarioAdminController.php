<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\Entities\ReporteDiario;
use Features\Reportes\Domain\Exceptions\ReporteDiarioNoEncontradoException;
use Features\Reportes\Domain\UseCases\DescargarReporteDiarioUseCase;
use Features\Reportes\Domain\UseCases\GenerarVistaPreviaReporteUseCase;
use Features\Reportes\Domain\UseCases\ListarReportesDiariosUseCase;
use Features\Reportes\Domain\UseCases\ObtenerReporteDiarioUseCase;
use Features\Reportes\Domain\UseCases\RecuperarReporteDiarioHistoricoUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ReporteDiarioAdminController extends Controller
{
    public function __construct(
        private readonly ListarReportesDiariosUseCase $listar,
        private readonly ObtenerReporteDiarioUseCase $obtener,
        private readonly DescargarReporteDiarioUseCase $descargar,
        private readonly RecuperarReporteDiarioHistoricoUseCase $recuperarHistorico,
        private readonly GenerarVistaPreviaReporteUseCase $vistaPrevia,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return response()->json(['message' => 'Proyecto no encontrado.'], 404);
        }

        $fecha = $request->query('fecha');

        if ($fecha !== null && (! is_string($fecha) || ! $this->fechaValida($fecha))) {
            return response()->json(['message' => 'La fecha debe tener formato YYYY-MM-DD.'], 422);
        }

        $reportes = is_string($fecha)
            ? array_filter([$this->obtener->execute($proyectoId, $fecha)])
            : $this->listar->execute($proyectoId);

        return response()->json([
            'reportes' => array_values(array_map(
                fn (ReporteDiario $reporte): array => $this->serializar($reporte),
                $reportes,
            )),
        ]);
    }

    public function descargar(Request $request, string $fecha): Response
    {
        if (! $this->fechaValida($fecha)) {
            return response()->json(['message' => 'La fecha debe tener formato YYYY-MM-DD.'], 422);
        }

        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return response()->json(['message' => 'Proyecto no encontrado.'], 404);
        }

        $hoy = CarbonImmutable::now((string) config('reportes.zona', 'America/Santiago'))->toDateString();

        try {
            $reporte = $this->descargar->execute($proyectoId, $fecha);
            $contenido = $this->descargar->contenido($reporte);
        } catch (ReporteDiarioNoEncontradoException $exception) {
            if ($fecha >= $hoy) {
                return response()->json(['message' => $exception->getMessage()], 404);
            }

            try {
                $reporte = $this->recuperarHistorico->execute($proyectoId, $fecha);
                $contenido = $this->descargar->contenido($reporte);
            } catch (ReporteDiarioNoEncontradoException $recuperacion) {
                return response()->json(['message' => $recuperacion->getMessage()], 404);
            }
        }

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="reporte_diario_'.$fecha.'.pdf"',
            'Content-Length' => (string) strlen($contenido),
        ]);
    }

    public function vistaPrevia(Request $request, string $fecha): Response
    {
        if (! $this->fechaValida($fecha)) {
            return response()->json(['message' => 'La fecha debe tener formato YYYY-MM-DD.'], 422);
        }

        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return response()->json(['message' => 'Proyecto no encontrado.'], 404);
        }

        $hoy = CarbonImmutable::now((string) config('reportes.zona', 'America/Santiago'))->toDateString();

        if ($fecha !== $hoy) {
            return response()->json([
                'message' => 'La vista previa solo está disponible para el día actual. Descarga el reporte histórico para fechas pasadas.',
            ], 422);
        }

        try {
            $contenido = $this->vistaPrevia->execute($proyectoId, $fecha);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'No se pudo generar la vista previa.'], 500);
        }

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="reporte_parcial_'.$fecha.'.pdf"',
            'Content-Length' => (string) strlen($contenido),
        ]);
    }

    public function generar(Request $request, string $fecha): JsonResponse
    {
        if (! $this->fechaValida($fecha)) {
            return response()->json(['message' => 'La fecha debe tener formato YYYY-MM-DD.'], 422);
        }

        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return response()->json(['message' => 'Proyecto no encontrado.'], 404);
        }

        $hoy = CarbonImmutable::now((string) config('reportes.zona', 'America/Santiago'))->toDateString();

        if ($fecha > $hoy) {
            return response()->json(['message' => 'No se puede recuperar un reporte para una fecha futura.'], 422);
        }

        if ($fecha === $hoy) {
            return response()->json([
                'message' => 'El reporte del día se genera automáticamente al cierre. Usa la vista previa para consultar los movimientos en curso.',
            ], 422);
        }

        try {
            $reporte = $this->recuperarHistorico->execute($proyectoId, $fecha);
        } catch (ReporteDiarioNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json(['reporte' => $this->serializar($reporte)], 200);
    }

    private function proyectoId(Request $request): ?string
    {
        $proyectoId = $request->header('X-Proyecto-Id') ?? $request->input('proyecto_id');

        return is_string($proyectoId) && $proyectoId !== '' ? $proyectoId : null;
    }

    private function fechaValida(string $fecha): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1) {
            return false;
        }

        $parseada = CarbonImmutable::createFromFormat('!Y-m-d', $fecha);

        return $parseada !== false && $parseada->format('Y-m-d') === $fecha;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(ReporteDiario $reporte): array
    {
        return [
            'id' => $reporte->id(),
            'proyecto_id' => $reporte->proyectoId(),
            'fecha' => $reporte->fecha(),
            'estado' => $reporte->estado()->value,
            'tamano' => $reporte->tamano(),
            'generado_en' => $reporte->generadoEn(),
            'error' => $reporte->error(),
            'descarga_url' => url('/api/admin/reportes-diarios/'.$reporte->fecha().'/descargar'),
        ];
    }
}
