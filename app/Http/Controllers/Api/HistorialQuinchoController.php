<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\Reportes\Domain\Entities\HistorialQuinchoGuardado;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;
use Features\Reportes\Domain\UseCases\DescargarHistorialQuinchoUseCase;
use Features\Reportes\Domain\UseCases\ListarHistorialQuinchoUseCase;
use Features\Reportes\Domain\UseCases\RecuperarHistorialQuinchoUseCase;
use Features\Reportes\Domain\UseCases\VistaPreviaHistorialQuinchoUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Historial del quincho: PDF diarios y mensuales guardados, recuperación de
 * períodos ya terminados y vista previa parcial del día en curso.
 */
final class HistorialQuinchoController extends Controller
{
    public function __construct(
        private readonly ListarHistorialQuinchoUseCase $listar,
        private readonly DescargarHistorialQuinchoUseCase $descargar,
        private readonly RecuperarHistorialQuinchoUseCase $recuperar,
        private readonly VistaPreviaHistorialQuinchoUseCase $vistaPrevia,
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
                fn (HistorialQuinchoGuardado $reporte): array => $this->serializar($reporte),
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
            'Content-Disposition' => 'attachment; filename="historial_quincho_'.$tipo.'_'.$clave.'.pdf"',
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
            Log::error('No se pudo recuperar el historial del quincho.', [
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
            Log::error('No se pudo generar la vista previa del historial del quincho.', [
                'proyecto_id' => $proyectoId,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'No se pudo generar la vista previa.'], 500);
        }

        return response($resultado['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="historial_quincho_parcial_'.$resultado['fecha'].'.pdf"',
            'X-Reporte-Parcial' => '1',
        ]);
    }

    /** @return array<string, mixed> */
    private function serializar(HistorialQuinchoGuardado $reporte): array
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
