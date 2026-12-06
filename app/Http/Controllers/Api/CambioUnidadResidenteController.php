<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CambioUnidad\MoverResidenteRequest;
use Features\Acceso\Domain\Entities\CambioUnidadHistorial;
use Features\Acceso\Domain\Entities\UnidadConOcupantesActivos;
use Features\Acceso\Domain\Entities\VinculoUnidad;
use Features\Acceso\Domain\Exceptions\SeparacionRolesException;
use Features\Acceso\Domain\Exceptions\UnidadNoDisponibleException;
use Features\Acceso\Domain\Exceptions\UnidadOcupadaException;
use Features\Acceso\Domain\Exceptions\VinculoNoEncontradoException;
use Features\Acceso\Domain\Exceptions\VinculoNoModificableException;
use Features\Acceso\Domain\UseCases\LiberarUnidadUseCase;
use Features\Acceso\Domain\UseCases\ListarHistorialCambioUnidadUseCase;
use Features\Acceso\Domain\UseCases\ListarOcupantesConUnidadUseCase;
use Features\Acceso\Domain\UseCases\ListarUnidadesConOcupantesUseCase;
use Features\Acceso\Domain\UseCases\MoverResidenteDeUnidadUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

final class CambioUnidadResidenteController extends Controller
{
    public function __construct(
        private readonly ListarOcupantesConUnidadUseCase $listarOcupantes,
        private readonly ListarUnidadesConOcupantesUseCase $listarUnidades,
        private readonly MoverResidenteDeUnidadUseCase $mover,
        private readonly LiberarUnidadUseCase $liberar,
        private readonly ListarHistorialCambioUnidadUseCase $listarHistorial,
    ) {}

    public function ocupantes(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validate([
            'busqueda' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json([
            'ocupantes' => array_map(
                fn (VinculoUnidad $vinculo): array => $this->serializarVinculo($vinculo),
                $this->listarOcupantes->execute(
                    $proyectoId,
                    $datos['busqueda'] ?? null,
                ),
            ),
        ]);
    }

    public function unidades(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validate([
            'busqueda' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json([
            'unidades' => array_map(
                fn (UnidadConOcupantesActivos $unidad): array => $this->serializarUnidad($unidad),
                $this->listarUnidades->execute(
                    $proyectoId,
                    $datos['busqueda'] ?? null,
                ),
            ),
        ]);
    }

    public function mover(MoverResidenteRequest $request, string $vinculoId): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $vinculo = $this->mover->execute(
                $vinculoId,
                (string) $request->validated('unidad_principal_id'),
                $proyectoId,
                (string) $request->user()->getAuthIdentifier(),
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'vinculo' => $this->serializarVinculo($vinculo),
        ]);
    }

    public function liberar(Request $request, string $unidadId): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $liberados = $this->liberar->execute(
                $unidadId,
                $proyectoId,
                (string) $request->user()->getAuthIdentifier(),
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json(['liberados' => $liberados]);
    }

    public function historial(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validate([
            'tipo' => ['nullable', 'string', Rule::in(['mover', 'liberar'])],
        ]);

        return response()->json([
            'cambios' => array_map(
                fn (CambioUnidadHistorial $cambio): array => $this->serializarHistorial($cambio),
                $this->listarHistorial->execute(
                    $proyectoId,
                    $datos['tipo'] ?? null,
                ),
            ),
        ]);
    }

    private function respuestaError(Throwable $exception): ?JsonResponse
    {
        $status = match (true) {
            $exception instanceof UnidadNoDisponibleException,
            $exception instanceof VinculoNoEncontradoException => 404,
            $exception instanceof UnidadOcupadaException => 409,
            $exception instanceof VinculoNoModificableException,
            $exception instanceof SeparacionRolesException => 422,
            default => null,
        };

        return $status === null
            ? null
            : response()->json(['message' => $exception->getMessage()], $status);
    }

    private function proyectoId(Request $request): ?string
    {
        $proyectoId = $request->header('X-Proyecto-Id') ?? $request->input('proyecto_id');

        return $proyectoId === null || $proyectoId === '' ? null : (string) $proyectoId;
    }

    private function proyectoSinEncontrar(): JsonResponse
    {
        return response()->json(['message' => 'Proyecto no encontrado.'], 404);
    }

    /** @return array<string, mixed> */
    private function serializarVinculo(VinculoUnidad $vinculo): array
    {
        return [
            'id' => $vinculo->id(),
            'unidad_principal_id' => $vinculo->unidadPrincipalId(),
            'unidad' => $vinculo->unidadIdentificador(),
            'agrupacion' => $vinculo->agrupacionNombre(),
            'proyecto_id' => $vinculo->proyectoId(),
            'usuario_id' => $vinculo->usuarioId(),
            'usuario_nombre' => $vinculo->usuarioNombre(),
            'usuario_rut' => $vinculo->usuarioRut(),
            'usuario_email' => $vinculo->usuarioEmail(),
            'tipo_vinculo' => $vinculo->tipo()->value,
            'fecha_inicio' => $vinculo->fechaInicio(),
            'fecha_fin' => $vinculo->fechaFin(),
            'es_actual' => $vinculo->esActual(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarHistorial(CambioUnidadHistorial $cambio): array
    {
        return [
            'id' => $cambio->id(),
            'usuario' => $cambio->usuarioNombre(),
            'tipo' => $cambio->tipo(),
            'resumen' => $cambio->resumen(),
            'creado_en' => $cambio->creadoEn(),
            'datos' => $cambio->datos(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarUnidad(UnidadConOcupantesActivos $unidad): array
    {
        return [
            'id' => $unidad->id(),
            'identificador' => $unidad->identificador(),
            'agrupacion' => $unidad->agrupacionNombre(),
            'disponible' => $unidad->disponible(),
            'propietario' => $unidad->propietario() !== null
                ? $this->serializarVinculo($unidad->propietario())
                : null,
            'ocupantes' => array_map(
                fn (VinculoUnidad $vinculo): array => $this->serializarVinculo($vinculo),
                $unidad->ocupantes(),
            ),
        ];
    }
}
