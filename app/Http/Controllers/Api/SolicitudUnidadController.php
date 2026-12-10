<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SolicitudesResidente\SolicitarUnidadRequest;
use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\SolicitudesResidente\Domain\Entities\ProyectoRegistro;
use Features\SolicitudesResidente\Domain\Entities\UnidadRegistro;
use Features\SolicitudesResidente\Domain\Exceptions\SolicitudDuplicadaException;
use Features\SolicitudesResidente\Domain\Exceptions\SolicitudInvalidaException;
use Features\SolicitudesResidente\Domain\Exceptions\SolicitudNoAutorizadaException;
use Features\SolicitudesResidente\Domain\UseCases\ListarProyectosSolicitudUnidadUseCase;
use Features\SolicitudesResidente\Domain\UseCases\ListarUnidadesDisponiblesUseCase;
use Features\SolicitudesResidente\Domain\UseCases\SolicitarUnidadAdicionalUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Solicitud de unidad adicional por parte de un propietario ya registrado.
 */
final class SolicitudUnidadController extends Controller
{
    public function __construct(
        private readonly ListarProyectosSolicitudUnidadUseCase $listarProyectos,
        private readonly ListarUnidadesDisponiblesUseCase $listarUnidades,
        private readonly SolicitarUnidadAdicionalUseCase $solicitar,
    ) {}

    public function proyectos(Request $request): JsonResponse
    {
        try {
            $proyectos = $this->listarProyectos->execute((string) $request->user()->getKey());
        } catch (SolicitudNoAutorizadaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        }

        return response()->json([
            'proyectos' => array_map(fn (ProyectoRegistro $proyecto) => [
                'id' => $proyecto->id(),
                'nombre' => $proyecto->nombre(),
            ], $proyectos),
        ]);
    }

    public function unidades(Request $request, string $proyectoId): JsonResponse
    {
        $tipo = TipoVinculo::tryFrom((string) $request->query('tipo', TipoVinculo::Propietario->value));

        if ($tipo === null) {
            return response()->json(['message' => 'Tipo de vínculo no válido.'], 422);
        }

        try {
            $unidades = $this->listarUnidades->execute(
                (string) $request->user()->getKey(),
                $proyectoId,
                $tipo,
            );
        } catch (SolicitudNoAutorizadaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        } catch (SolicitudInvalidaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'unidades' => array_map(fn (UnidadRegistro $unidad) => [
                'id' => $unidad->id(),
                'identificador' => $unidad->identificador(),
                'agrupacion' => $unidad->agrupacion(),
                'etiqueta' => $unidad->etiqueta(),
            ], $unidades),
        ]);
    }

    public function store(SolicitarUnidadRequest $request): JsonResponse
    {
        try {
            $solicitudId = $this->solicitar->execute(
                (string) $request->user()->getKey(),
                (string) $request->input('proyecto_id'),
                (string) $request->input('unidad_principal_id'),
                TipoVinculo::from((string) $request->input('tipo_vinculo')),
            );
        } catch (SolicitudNoAutorizadaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        } catch (SolicitudDuplicadaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        } catch (SolicitudInvalidaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'id' => $solicitudId,
            'estado' => 'pendiente',
            'message' => 'Tu solicitud fue enviada. El administrador del proyecto debe aprobarla.',
        ], 201);
    }
}
