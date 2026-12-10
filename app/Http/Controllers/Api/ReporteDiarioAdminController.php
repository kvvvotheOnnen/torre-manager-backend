<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Features\Reportes\Domain\Entities\ReporteDiario;
use Features\Reportes\Domain\Exceptions\ReporteDiarioNoEncontradoException;
use Features\Reportes\Domain\UseCases\DescargarReporteDiarioUseCase;
use Features\Reportes\Domain\UseCases\GenerarReporteDiarioUseCase;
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
        private readonly GenerarReporteDiarioUseCase $generar,
        private readonly DescargarReporteDiarioUseCase $descargar,
        private readonly RecuperarReporteDiarioHistoricoUseCase $recuperarHistorico,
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

        try {
            $reporte = $this->descargar->execute($proyectoId, $fecha);
            $contenido = $this->descargar->contenido($reporte);
        } catch (ReporteDiarioNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="reporte_diario_'.$fecha.'.pdf"',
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
            return response()->json(['message' => 'No se puede generar un reporte para una fecha futura.'], 422);
        }

        if ($fecha < $hoy) {
            try {
                $reporte = $this->recuperarHistorico->execute($proyectoId, $fecha);
            } catch (ReporteDiarioNoEncontradoException $exception) {
                return response()->json(['message' => $exception->getMessage()], 404);
            }

            return response()->json(['reporte' => $this->serializar($reporte)], 200);
        }

        try {
            $reporte = $this->generar->execute(
                $proyectoId,
                $fecha,
                $request->boolean('forzar'),
                'manual',
            );
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'No se pudo generar el reporte.'], 500);
        }

        return response()->json(['reporte' => $this->serializar($reporte)], 201);
    }

    private function proyectoId(Request $request): ?string
    {
        $proyectoId = $request->header('X-Proyecto-Id') ?? $request->input('proyecto_id');

        return is_string($proyectoId) && $proyectoId !== '' ? $proyectoId : null;
    }

    private function fechaValida(string $fecha): bool
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $fecha) === 1;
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
