<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Conserjes\CambiarEstadoConserjeRequest;
use App\Http\Requests\Conserjes\StoreConserjeRequest;
use App\Http\Requests\Conserjes\VincularConserjeRequest;
use Features\Auth\Domain\Exceptions\RutInvalidoException;
use Features\Conserjes\Domain\Entities\Conserje;
use Features\Conserjes\Domain\Exceptions\ConserjeDuplicadoException;
use Features\Conserjes\Domain\Exceptions\ConserjeInvalidoException;
use Features\Conserjes\Domain\Exceptions\ConserjeNoEncontradoException;
use Features\Conserjes\Domain\UseCases\CambiarEstadoConserjeUseCase;
use Features\Conserjes\Domain\UseCases\CrearConserjeUseCase;
use Features\Conserjes\Domain\UseCases\ListarConserjesUseCase;
use Features\Conserjes\Domain\UseCases\VincularConserjeUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class ConserjesController extends Controller
{
    public function __construct(
        private readonly ListarConserjesUseCase $listarConserjes,
        private readonly CrearConserjeUseCase $crearConserje,
        private readonly VincularConserjeUseCase $vincularConserje,
        private readonly CambiarEstadoConserjeUseCase $cambiarEstadoConserje,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'conserjes' => array_map(
                fn (Conserje $conserje): array => $this->serializar($conserje),
                $this->listarConserjes->execute($proyectoId),
            ),
        ]);
    }

    public function store(StoreConserjeRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $conserje = $this->crearConserje->execute(
                $proyectoId,
                $request->string('nombre')->toString(),
                $request->string('email')->toString(),
                $request->string('password')->toString(),
                $request->string('rut')->toString(),
            );
        } catch (InvalidArgumentException|RutInvalidoException|ConserjeInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (ConserjeDuplicadoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }

        return response()->json([
            'conserje' => $this->serializar($conserje),
            'vinculado' => false,
        ], 201);
    }

    public function vincular(VincularConserjeRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $conserje = $this->vincularConserje->execute(
                $proyectoId,
                $request->string('email')->toString(),
            );
        } catch (InvalidArgumentException|ConserjeInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (ConserjeNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json([
            'conserje' => $this->serializar($conserje),
            'vinculado' => true,
        ]);
    }

    public function cambiarEstado(
        CambiarEstadoConserjeRequest $request,
        string $usuarioId,
    ): JsonResponse {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $conserje = $this->cambiarEstadoConserje->execute(
                $proyectoId,
                $usuarioId,
                $request->string('estado')->toString(),
            );
        } catch (InvalidArgumentException|ConserjeInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (ConserjeNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json(['conserje' => $this->serializar($conserje)]);
    }

    private function proyectoId(Request $request): ?string
    {
        $proyectoId = $request->header('X-Proyecto-Id');

        return $proyectoId === null || $proyectoId === '' ? null : (string) $proyectoId;
    }

    private function proyectoSinEncontrar(): JsonResponse
    {
        return response()->json(['message' => 'Debes indicar el proyecto activo.'], 422);
    }

    /** @return array<string, mixed> */
    private function serializar(Conserje $conserje): array
    {
        return [
            'id' => $conserje->usuarioId(),
            'nombre' => $conserje->nombre(),
            'email' => $conserje->correo(),
            'rut' => $conserje->rut(),
            'estado' => $conserje->estado(),
        ];
    }
}
