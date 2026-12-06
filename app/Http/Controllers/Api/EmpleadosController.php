<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empleados\ActualizarSueldoEmpleadoRequest;
use App\Http\Requests\Empleados\StoreEmpleadoRequest;
use Features\Auth\Domain\Exceptions\RutInvalidoException;
use Features\Empleados\Domain\Entities\Empleado;
use Features\Empleados\Domain\Entities\EmpleadoHistorial;
use Features\Empleados\Domain\Exceptions\EmpleadoDuplicadoException;
use Features\Empleados\Domain\Exceptions\EmpleadoNoEncontradoException;
use Features\Empleados\Domain\UseCases\ActualizarSueldoEmpleadoUseCase;
use Features\Empleados\Domain\UseCases\CrearEmpleadoUseCase;
use Features\Empleados\Domain\UseCases\EliminarEmpleadoUseCase;
use Features\Empleados\Domain\UseCases\ListarEmpleadosUseCase;
use Features\Empleados\Domain\UseCases\ListarHistorialEmpleadosUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class EmpleadosController extends Controller
{
    public function __construct(
        private readonly ListarEmpleadosUseCase $listarEmpleados,
        private readonly CrearEmpleadoUseCase $crearEmpleado,
        private readonly ActualizarSueldoEmpleadoUseCase $actualizarSueldo,
        private readonly EliminarEmpleadoUseCase $eliminarEmpleado,
        private readonly ListarHistorialEmpleadosUseCase $listarHistorial,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'empleados' => array_map(
                fn (Empleado $empleado): array => $this->serializarEmpleado($empleado),
                $this->listarEmpleados->execute($proyectoId),
            ),
        ]);
    }

    public function historial(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'historial' => array_map(
                fn (EmpleadoHistorial $registro): array => $this->serializarHistorial($registro),
                $this->listarHistorial->execute($proyectoId),
            ),
        ]);
    }

    public function store(StoreEmpleadoRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $empleado = $this->crearEmpleado->execute(
                proyectoId: $proyectoId,
                usuarioId: (string) $request->user()->getAuthIdentifier(),
                nombreCompleto: $request->string('nombre_completo')->toString(),
                ocupacion: $request->string('ocupacion')->toString(),
                rut: $request->string('rut')->toString(),
                telefono: $request->string('telefono')->toString(),
                telefonoEmergencia: $request->string('telefono_emergencia')->toString(),
            );
        } catch (InvalidArgumentException|RutInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (EmpleadoDuplicadoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }

        return response()->json([
            'empleado' => $this->serializarEmpleado($empleado),
        ], 201);
    }

    public function actualizarSueldo(
        ActualizarSueldoEmpleadoRequest $request,
        string $id,
    ): JsonResponse {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $empleado = $this->actualizarSueldo->execute(
                id: $id,
                proyectoId: $proyectoId,
                usuarioId: (string) $request->user()->getAuthIdentifier(),
                sueldoBruto: (int) $request->input('sueldo_bruto'),
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (EmpleadoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json([
            'empleado' => $this->serializarEmpleado($empleado),
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $this->eliminarEmpleado->execute(
                id: $id,
                proyectoId: $proyectoId,
                usuarioId: (string) $request->user()->getAuthIdentifier(),
            );
        } catch (EmpleadoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json(null, 204);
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

    /** @return array<string, mixed> */
    private function serializarEmpleado(Empleado $empleado): array
    {
        return [
            'id' => $empleado->id(),
            'nombre_completo' => $empleado->nombreCompleto(),
            'ocupacion' => $empleado->ocupacion(),
            'rut' => $empleado->rut(),
            'telefono' => $empleado->telefono(),
            'telefono_emergencia' => $empleado->telefonoEmergencia(),
            'sueldo_bruto' => $empleado->sueldoBruto(),
            'creado_en' => $empleado->creadoEn(),
            'actualizado_en' => $empleado->actualizadoEn(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarHistorial(EmpleadoHistorial $registro): array
    {
        return [
            'id' => $registro->id(),
            'empleado_id' => $registro->empleadoId(),
            'empleado_nombre' => $registro->empleadoNombre(),
            'empleado_rut' => $registro->empleadoRut(),
            'accion' => $registro->accion()->value,
            'sueldo_anterior' => $registro->sueldoAnterior(),
            'sueldo_nuevo' => $registro->sueldoNuevo(),
            'usuario_nombre' => $registro->usuarioNombre(),
            'creado_en' => $registro->creadoEn(),
        ];
    }
}
