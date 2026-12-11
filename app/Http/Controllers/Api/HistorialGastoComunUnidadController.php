<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Features\Reportes\Domain\Exceptions\RangoHistorialInvalidoException;
use Features\Reportes\Domain\Exceptions\UnidadReporteNoEncontradaException;
use Features\Reportes\Domain\UseCases\VistaPreviaHistorialGastoComunUnidadUseCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vista previa del historial de gasto común de una unidad: el PDF se genera
 * en el momento y no se guarda.
 */
final class HistorialGastoComunUnidadController extends Controller
{
    public function __construct(
        private readonly VistaPreviaHistorialGastoComunUnidadUseCase $vistaPrevia,
    ) {}

    public function vistaPrevia(Request $request, string $unidad): Response
    {
        $proyectoId = $request->header('X-Proyecto-Id');

        if (! is_string($proyectoId) || $proyectoId === '') {
            return response()->json(['message' => 'Debes indicar el proyecto activo.'], 422);
        }

        $desde = $request->query('desde');
        $hasta = $request->query('hasta');

        try {
            $resultado = $this->vistaPrevia->execute(
                $proyectoId,
                $unidad,
                is_string($desde) && $desde !== '' ? $desde : null,
                is_string($hasta) && $hasta !== '' ? $hasta : null,
                now((string) config('reportes.zona', 'America/Santiago'))->toDateTimeImmutable(),
            );
        } catch (RangoHistorialInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (UnidadReporteNoEncontradaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        } catch (\Throwable $exception) {
            Log::error('No se pudo generar el historial de gasto común de la unidad.', [
                'proyecto_id' => $proyectoId,
                'unidad_id' => $unidad,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'No se pudo generar el historial.'], 500);
        }

        $nombre = 'historial-gasto-comun-unidad-'.$unidad.'-'.$resultado['desde'].'-a-'.$resultado['hasta'].'.pdf';

        return response($resultado['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nombre.'"',
        ]);
    }
}
