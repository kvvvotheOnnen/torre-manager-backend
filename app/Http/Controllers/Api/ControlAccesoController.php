<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ControlAcceso\ActualizarConfiguracionRequest;
use App\Http\Requests\ControlAcceso\SalidaAccesoRequest;
use App\Http\Requests\ControlAcceso\StoreAccesoRequest;
use App\Http\Requests\ControlAcceso\StoreVisitaRequest;
use Features\ControlAcceso\Domain\Entities\ConfiguracionControlAcceso;
use Features\ControlAcceso\Domain\Entities\Estacionamiento;
use Features\ControlAcceso\Domain\Entities\RegistroAcceso;
use Features\ControlAcceso\Domain\Entities\RegistroVehiculo;
use Features\ControlAcceso\Domain\Entities\TipoMovimiento;
use Features\ControlAcceso\Domain\Entities\TipoPersona;
use Features\ControlAcceso\Domain\Entities\UnidadConOcupantes;
use Features\ControlAcceso\Domain\Entities\Visita;
use Features\ControlAcceso\Domain\Exceptions\AccesoNoDisponibleException;
use Features\ControlAcceso\Domain\Exceptions\AccesoNoEncontradoException;
use Features\ControlAcceso\Domain\Exceptions\AccionControlAccesoNoPermitidaException;
use Features\ControlAcceso\Domain\Exceptions\ControlAccesoInvalidoException;
use Features\ControlAcceso\Domain\Exceptions\EstacionamientoNoDisponibleException;
use Features\ControlAcceso\Domain\Exceptions\EstacionamientoNoEncontradoException;
use Features\ControlAcceso\Domain\Exceptions\VisitaNoDisponibleException;
use Features\ControlAcceso\Domain\Exceptions\VisitaNoEncontradaException;
use Features\ControlAcceso\Domain\UseCases\ActualizarConfiguracionUseCase;
use Features\ControlAcceso\Domain\UseCases\CancelarVisitaUseCase;
use Features\ControlAcceso\Domain\UseCases\CrearVisitaUseCase;
use Features\ControlAcceso\Domain\UseCases\ListarBitacoraUseCase;
use Features\ControlAcceso\Domain\UseCases\ListarEstacionamientosUseCase;
use Features\ControlAcceso\Domain\UseCases\ListarMisVisitasUseCase;
use Features\ControlAcceso\Domain\UseCases\ListarUnidadesConOcupantesUseCase;
use Features\ControlAcceso\Domain\UseCases\ListarVisitasEsperadasUseCase;
use Features\ControlAcceso\Domain\UseCases\ListarVisitasPasadasUseCase;
use Features\ControlAcceso\Domain\UseCases\ObtenerConfiguracionUseCase;
use Features\ControlAcceso\Domain\UseCases\RegistrarAccesoUseCase;
use Features\ControlAcceso\Domain\UseCases\RegistrarSalidaUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

final class ControlAccesoController extends Controller
{
    public function __construct(
        private readonly ListarMisVisitasUseCase $misVisitas,
        private readonly CrearVisitaUseCase $crearVisita,
        private readonly CancelarVisitaUseCase $cancelarVisita,
        private readonly ListarVisitasEsperadasUseCase $visitasEsperadas,
        private readonly ListarVisitasPasadasUseCase $visitasPasadas,
        private readonly ListarUnidadesConOcupantesUseCase $unidades,
        private readonly RegistrarAccesoUseCase $registrarAcceso,
        private readonly RegistrarSalidaUseCase $registrarSalida,
        private readonly ListarBitacoraUseCase $bitacora,
        private readonly ListarEstacionamientosUseCase $estacionamientos,
        private readonly ObtenerConfiguracionUseCase $obtenerConfiguracion,
        private readonly ActualizarConfiguracionUseCase $actualizarConfiguracion,
    ) {}

    public function misVisitas(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $usuarioId = $this->usuarioId($request);

        return response()->json([
            'visitas' => array_map(
                fn (Visita $visita): array => $this->serializarVisita(
                    $visita,
                    $visita->esDeUsuario($usuarioId),
                ),
                $this->misVisitas->execute($usuarioId, $proyectoId),
            ),
        ]);
    }

    public function storeVisita(StoreVisitaRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validated();

        try {
            $visita = $this->crearVisita->execute(
                proyectoId: $proyectoId,
                usuarioId: $this->usuarioId($request),
                unidadPrincipalId: (string) $datos['unidad_principal_id'],
                nombreVisitante: (string) $datos['nombre_visitante'],
                documento: $datos['documento'] ?? null,
                telefono: $datos['telefono'] ?? null,
                cantidadPersonas: (int) $datos['cantidad_personas'],
                fecha: (string) $datos['fecha'],
                horaDesde: (string) $datos['hora_desde'],
                horaHasta: (string) $datos['hora_hasta'],
                requiereEstacionamiento: (bool) ($datos['requiere_estacionamiento'] ?? false),
                patente: $datos['patente'] ?? null,
                notas: $datos['notas'] ?? null,
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'visita' => $this->serializarVisita($visita, true),
        ], 201);
    }

    public function cancelarVisita(Request $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $visita = $this->cancelarVisita->execute($id, $proyectoId, $this->usuarioId($request));
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'visita' => $this->serializarVisita($visita, true),
        ]);
    }

    public function visitasEsperadas(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'visitas' => array_map(
                fn (Visita $visita): array => $this->serializarVisita($visita, false),
                $this->visitasEsperadas->execute($proyectoId),
            ),
        ]);
    }

    public function visitasPasadas(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'visitas' => array_map(
                fn (Visita $visita): array => $this->serializarVisita($visita, false),
                $this->visitasPasadas->execute($proyectoId),
            ),
        ]);
    }

    public function unidades(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'unidades' => array_map(
                fn (UnidadConOcupantes $unidad): array => $this->serializarUnidad($unidad),
                $this->unidades->execute($proyectoId),
            ),
        ]);
    }

    public function registrarAcceso(StoreAccesoRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validated();

        try {
            $acceso = $this->registrarAcceso->execute(
                proyectoId: $proyectoId,
                registradoPorId: $this->usuarioId($request),
                tipoPersona: TipoPersona::from((string) $datos['tipo_persona']),
                visitaId: isset($datos['visita_id']) ? (string) $datos['visita_id'] : null,
                unidadPrincipalId: isset($datos['unidad_principal_id']) ? (string) $datos['unidad_principal_id'] : null,
                usuarioResidenteId: isset($datos['usuario_residente_id']) ? (string) $datos['usuario_residente_id'] : null,
                nombre: (string) ($datos['nombre'] ?? ''),
                documento: $datos['documento'] ?? null,
                patente: $datos['patente'] ?? null,
                usarEstacionamiento: (bool) ($datos['usar_estacionamiento'] ?? false),
                estacionamientoId: isset($datos['estacionamiento_id']) ? (string) $datos['estacionamiento_id'] : null,
                observaciones: $datos['observaciones'] ?? null,
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'acceso' => $this->serializarAcceso($acceso),
        ], 201);
    }

    public function registrarSalida(SalidaAccesoRequest $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $cerrarVehiculo = $request->has('cerrar_vehiculo')
            ? $request->boolean('cerrar_vehiculo')
            : true;

        try {
            $salida = $this->registrarSalida->execute(
                accesoId: $id,
                proyectoId: $proyectoId,
                registradoPorId: $this->usuarioId($request),
                cerrarVehiculo: $cerrarVehiculo,
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'salida' => $this->serializarAcceso($salida),
        ]);
    }

    public function bitacora(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'tipo_persona' => ['nullable', Rule::enum(TipoPersona::class)],
            'tipo_movimiento' => ['nullable', Rule::enum(TipoMovimiento::class)],
            'unidad_principal_id' => ['nullable', 'integer', 'min:1'],
            'patente' => ['nullable', 'string', 'max:12'],
            'solo_abiertos' => ['nullable', 'boolean'],
        ]);

        return response()->json([
            'accesos' => array_map(
                fn (RegistroAcceso $acceso): array => $this->serializarAcceso($acceso),
                $this->bitacora->execute($proyectoId, $datos),
            ),
        ]);
    }

    public function estacionamientos(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'estacionamientos' => array_map(
                fn (Estacionamiento $estacionamiento): array => $this->serializarEstacionamiento($estacionamiento),
                $this->estacionamientos->execute($proyectoId),
            ),
        ]);
    }

    public function configuracion(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'configuracion' => $this->serializarConfiguracion(
                $this->obtenerConfiguracion->execute($proyectoId),
            ),
        ]);
    }

    public function actualizarConfiguracion(ActualizarConfiguracionRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $configuracion = $this->actualizarConfiguracion->execute(
                proyectoId: $proyectoId,
                horaLimite: (string) $request->validated('hora_limite'),
                minutosTolerancia: (int) $request->validated('minutos_tolerancia'),
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'configuracion' => $this->serializarConfiguracion($configuracion),
        ]);
    }

    private function respuestaError(Throwable $exception): ?JsonResponse
    {
        $status = match (true) {
            $exception instanceof VisitaNoEncontradaException,
            $exception instanceof AccesoNoEncontradoException,
            $exception instanceof EstacionamientoNoEncontradoException => 404,
            $exception instanceof AccionControlAccesoNoPermitidaException => 403,
            $exception instanceof VisitaNoDisponibleException,
            $exception instanceof AccesoNoDisponibleException,
            $exception instanceof EstacionamientoNoDisponibleException => 409,
            $exception instanceof ControlAccesoInvalidoException => 422,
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

    private function usuarioId(Request $request): string
    {
        return (string) $request->user()->getAuthIdentifier();
    }

    private function proyectoSinEncontrar(): JsonResponse
    {
        return response()->json(['message' => 'Proyecto no encontrado.'], 404);
    }

    /** @return array<string, mixed> */
    private function serializarVisita(Visita $visita, bool $esPropia): array
    {
        return [
            'id' => $visita->id(),
            'proyecto_id' => $visita->proyectoId(),
            'unidad_principal_id' => $visita->unidadPrincipalId(),
            'unidad_identificador' => $visita->unidadIdentificador(),
            'usuario_id' => $visita->usuarioId(),
            'usuario_nombre' => $visita->usuarioNombre(),
            'origen' => $visita->origen()->value,
            'nombre_visitante' => $visita->nombreVisitante(),
            'documento' => $visita->documento(),
            'telefono' => $visita->telefono(),
            'cantidad_personas' => $visita->cantidadPersonas(),
            'fecha' => $visita->fecha(),
            'hora_desde' => $visita->horaDesde(),
            'hora_hasta' => $visita->horaHasta(),
            'requiere_estacionamiento' => $visita->requiereEstacionamiento(),
            'patente' => $visita->patente(),
            'notas' => $visita->notas(),
            'estado' => $visita->estado()->value,
            'estado_etiqueta' => $visita->estado()->etiqueta(),
            'es_propia' => $esPropia,
            'puede_cancelar' => $esPropia && $visita->puedeCancelar(),
            'creado_en' => $visita->creadoEn(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarAcceso(RegistroAcceso $acceso): array
    {
        return [
            'id' => $acceso->id(),
            'proyecto_id' => $acceso->proyectoId(),
            'visita_id' => $acceso->visitaId(),
            'unidad_principal_id' => $acceso->unidadPrincipalId(),
            'unidad_identificador' => $acceso->unidadIdentificador(),
            'usuario_residente_id' => $acceso->usuarioResidenteId(),
            'tipo_persona' => $acceso->tipoPersona()->value,
            'tipo_persona_etiqueta' => $acceso->tipoPersona()->etiqueta(),
            'nombre' => $acceso->nombre(),
            'documento' => $acceso->documento(),
            'tipo_movimiento' => $acceso->tipoMovimiento()->value,
            'registro_entrada_id' => $acceso->registroEntradaId(),
            'ocurrido_at' => $acceso->ocurridoAt(),
            'registrado_por_nombre' => $acceso->registradoPorNombre(),
            'observaciones' => $acceso->observaciones(),
            'salida_en' => $acceso->salidaEn(),
            'esta_dentro' => $acceso->estaDentro(),
            'vehiculo' => $acceso->vehiculo() !== null
                ? $this->serializarVehiculo($acceso->vehiculo())
                : null,
            'creado_en' => $acceso->creadoEn(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarVehiculo(RegistroVehiculo $vehiculo): array
    {
        return [
            'id' => $vehiculo->id(),
            'unidad_principal_id' => $vehiculo->unidadPrincipalId(),
            'unidad_identificador' => $vehiculo->unidadIdentificador(),
            'patente' => $vehiculo->patente(),
            'tipo_vehiculo' => $vehiculo->tipoVehiculo()->value,
            'tipo_vehiculo_etiqueta' => $vehiculo->tipoVehiculo()->etiqueta(),
            'estacionamiento_id' => $vehiculo->estacionamientoId(),
            'estacionamiento_identificador' => $vehiculo->estacionamientoIdentificador(),
            'entrada_en' => $vehiculo->entradaEn(),
            'salida_en' => $vehiculo->salidaEn(),
            'vigencia_hasta' => $vehiculo->vigenciaHasta(),
            'vencido' => $vehiculo->vencido(),
            'esta_dentro' => $vehiculo->estaDentro(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarEstacionamiento(Estacionamiento $estacionamiento): array
    {
        return [
            'id' => $estacionamiento->id(),
            'unidad_principal_id' => $estacionamiento->unidadPrincipalId(),
            'identificador' => $estacionamiento->identificador(),
            'asignacion' => $estacionamiento->asignacion(),
            'ocupado' => $estacionamiento->ocupado(),
            'disponible' => $estacionamiento->disponible(),
            'patente' => $estacionamiento->patente(),
            'entrada_en' => $estacionamiento->entradaEn(),
            'vigencia_hasta' => $estacionamiento->vigenciaHasta(),
            'vencido' => $estacionamiento->vencido(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarUnidad(UnidadConOcupantes $unidad): array
    {
        return [
            'id' => $unidad->id(),
            'identificador' => $unidad->identificador(),
            'agrupacion' => $unidad->agrupacionNombre(),
            'propietario' => $unidad->propietarioId() !== null ? [
                'usuario_id' => $unidad->propietarioId(),
                'nombre' => $unidad->propietarioNombre(),
                'tipo_vinculo' => 'propietario',
            ] : null,
            'ocupante' => $unidad->ocupanteId() !== null ? [
                'usuario_id' => $unidad->ocupanteId(),
                'nombre' => $unidad->ocupanteNombre(),
                'tipo_vinculo' => $unidad->ocupanteTipo(),
            ] : null,
            'estacionamientos' => array_map(
                fn (Estacionamiento $estacionamiento): array => $this->serializarEstacionamiento($estacionamiento),
                $unidad->estacionamientos(),
            ),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarConfiguracion(ConfiguracionControlAcceso $configuracion): array
    {
        return [
            'hora_limite_estacionamiento_visita' => $configuracion->horaLimiteEstacionamientoVisita(),
            'minutos_tolerancia' => $configuracion->minutosTolerancia(),
            'zona_horaria' => $configuracion->zonaHoraria(),
        ];
    }
}
