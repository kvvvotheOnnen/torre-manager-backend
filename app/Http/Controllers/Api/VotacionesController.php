<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Votaciones\EmitirVotoRequest;
use App\Http\Requests\Votaciones\StoreVotacionRequest;
use Features\Dashboard\Domain\Contracts\AutorizadorCapacidades;
use Features\Votaciones\Domain\Entities\EstadoVotacion;
use Features\Votaciones\Domain\Entities\OpcionVotacion;
use Features\Votaciones\Domain\Entities\ResultadoOpcion;
use Features\Votaciones\Domain\Entities\Votacion;
use Features\Votaciones\Domain\Exceptions\NoEsPropietarioException;
use Features\Votaciones\Domain\Exceptions\OpcionVotacionInvalidaException;
use Features\Votaciones\Domain\Exceptions\VotacionNoActivaException;
use Features\Votaciones\Domain\Exceptions\VotacionNoEncontradaException;
use Features\Votaciones\Domain\Exceptions\VotoDuplicadoException;
use Features\Votaciones\Domain\UseCases\CrearVotacionUseCase;
use Features\Votaciones\Domain\UseCases\EmitirVotoUseCase;
use Features\Votaciones\Domain\UseCases\ListarVotacionesUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class VotacionesController extends Controller
{
    public function __construct(
        private readonly ListarVotacionesUseCase $listarVotaciones,
        private readonly CrearVotacionUseCase $crearVotacion,
        private readonly EmitirVotoUseCase $emitirVoto,
        private readonly AutorizadorCapacidades $autorizador,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $estado = $this->estadoSolicitado($request);

        if ($estado === false) {
            return response()->json(['message' => 'Filtro de estado inválido.'], 422);
        }

        $usuarioId = (string) $request->user()->getAuthIdentifier();

        return response()->json([
            'votaciones' => array_map(
                fn (Votacion $votacion): array => $this->serializar($votacion),
                $this->listarVotaciones->execute(
                    $usuarioId,
                    $proyectoId,
                    $this->puedeGestionar($usuarioId, $proyectoId),
                    $estado,
                ),
            ),
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $usuarioId = (string) $request->user()->getAuthIdentifier();

        try {
            $votacion = $this->listarVotaciones->obtener(
                $usuarioId,
                $proyectoId,
                $this->puedeGestionar($usuarioId, $proyectoId),
                $id,
            );
        } catch (VotacionNoEncontradaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json([
            'votacion' => $this->serializar($votacion),
        ]);
    }

    public function store(StoreVotacionRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $votacion = $this->crearVotacion->execute(
                proyectoId: $proyectoId,
                usuarioId: (string) $request->user()->getAuthIdentifier(),
                titulo: $request->string('titulo')->toString(),
                descripcion: $request->string('descripcion')->toString(),
                fechaInicio: $request->string('fecha_inicio')->toString(),
                fechaFin: $request->string('fecha_fin')->toString(),
                opciones: array_values(array_map(
                    static fn (mixed $opcion): string => (string) $opcion,
                    (array) $request->input('opciones', []),
                )),
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'votacion' => $this->serializar($votacion),
        ], 201);
    }

    public function votar(EmitirVotoRequest $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $usuarioId = (string) $request->user()->getAuthIdentifier();

        try {
            $this->emitirVoto->execute(
                usuarioId: $usuarioId,
                proyectoId: $proyectoId,
                votacionId: $id,
                opcionId: (string) $request->input('opcion_id'),
            );
        } catch (VotacionNoEncontradaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        } catch (NoEsPropietarioException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        } catch (VotoDuplicadoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        } catch (VotacionNoActivaException|OpcionVotacionInvalidaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'votacion' => $this->serializar(
                $this->listarVotaciones->obtener(
                    $usuarioId,
                    $proyectoId,
                    $this->puedeGestionar($usuarioId, $proyectoId),
                    $id,
                ),
            ),
        ]);
    }

    private function puedeGestionar(string $usuarioId, string $proyectoId): bool
    {
        return $this->autorizador->puede($usuarioId, $proyectoId, 'votaciones.gestionar');
    }

    private function proyectoId(Request $request): ?string
    {
        $proyectoId = $request->header('X-Proyecto-Id') ?? $request->input('proyecto_id');

        return $proyectoId === null || $proyectoId === '' ? null : (string) $proyectoId;
    }

    private function proyectoSinEncontrar(): JsonResponse
    {
        return response()->json(['message' => 'Debes indicar el proyecto activo.'], 422);
    }

    private function estadoSolicitado(Request $request): EstadoVotacion|null|false
    {
        return match ($request->query('estado')) {
            null, '', 'todas' => null,
            'activas' => EstadoVotacion::Activa,
            'historial' => EstadoVotacion::Cerrada,
            default => false,
        };
    }

    /** @return array<string, mixed> */
    private function serializar(Votacion $votacion): array
    {
        return [
            'id' => $votacion->id(),
            'titulo' => $votacion->titulo(),
            'descripcion' => $votacion->descripcion(),
            'fecha_inicio' => $votacion->fechaInicio(),
            'fecha_fin' => $votacion->fechaFin(),
            'estado' => $votacion->estado()->value,
            'opciones' => array_map(
                static fn (OpcionVotacion $opcion): array => [
                    'id' => $opcion->id(),
                    'etiqueta' => $opcion->etiqueta(),
                    'orden' => $opcion->orden(),
                ],
                $votacion->opciones(),
            ),
            'total_votos' => $votacion->totalVotos(),
            'puede_votar' => $votacion->puedeVotar(),
            'ya_voto' => $votacion->yaVoto(),
            'mi_opcion_id' => $votacion->miOpcionId(),
            'resultados' => $votacion->resultados() === null
                ? null
                : array_map(
                    static fn (ResultadoOpcion $resultado): array => [
                        'opcion_id' => $resultado->opcionId(),
                        'etiqueta' => $resultado->etiqueta(),
                        'votos' => $resultado->votos(),
                        'porcentaje' => $resultado->porcentaje(),
                    ],
                    $votacion->resultados(),
                ),
            'creado_en' => $votacion->creadoEn(),
        ];
    }
}
