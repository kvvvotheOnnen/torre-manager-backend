<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reservas\ActualizarPrecioReferenciaRequest;
use App\Http\Requests\Reservas\AprobarReservaRequest;
use App\Http\Requests\Reservas\CalendarioReservaRequest;
use App\Http\Requests\Reservas\RechazarReservaRequest;
use App\Http\Requests\Reservas\StoreBloqueoReservaRequest;
use App\Http\Requests\Reservas\StoreReservaRequest;
use Features\Dashboard\Domain\Contracts\AutorizadorCapacidades;
use Features\Pagos\Domain\Exceptions\PasarelaWebpayNoConfiguradaException;
use Features\Reservas\Domain\Entities\BloqueoReserva;
use Features\Reservas\Domain\Entities\CalendarioEspacio;
use Features\Reservas\Domain\Entities\DiaCalendario;
use Features\Reservas\Domain\Entities\EspacioReservable;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Entities\TerminosReserva;
use Features\Reservas\Domain\Entities\UnidadReservable;
use Features\Reservas\Domain\Exceptions\AccionReservaNoPermitidaException;
use Features\Reservas\Domain\Exceptions\EspacioNoEncontradoException;
use Features\Reservas\Domain\Exceptions\PagoReservaInvalidoException;
use Features\Reservas\Domain\Exceptions\ReservaInvalidaException;
use Features\Reservas\Domain\Exceptions\ReservaNoDisponibleException;
use Features\Reservas\Domain\Exceptions\ReservaNoEncontradaException;
use Features\Reservas\Domain\UseCases\ActualizarPrecioReferenciaEspacioUseCase;
use Features\Reservas\Domain\UseCases\AprobarReservaUseCase;
use Features\Reservas\Domain\UseCases\BloquearDiaReservaUseCase;
use Features\Reservas\Domain\UseCases\CancelarReservaUseCase;
use Features\Reservas\Domain\UseCases\CrearReservaUseCase;
use Features\Reservas\Domain\UseCases\DesbloquearDiaReservaUseCase;
use Features\Reservas\Domain\UseCases\IniciarPagoReservaUseCase;
use Features\Reservas\Domain\UseCases\ListarBloqueosReservaUseCase;
use Features\Reservas\Domain\UseCases\ListarEspaciosReservablesUseCase;
use Features\Reservas\Domain\UseCases\ListarMisReservasUseCase;
use Features\Reservas\Domain\UseCases\ListarReservasUseCase;
use Features\Reservas\Domain\UseCases\ListarUnidadesReservablesUseCase;
use Features\Reservas\Domain\UseCases\ObtenerCalendarioEspacioUseCase;
use Features\Reservas\Domain\UseCases\RechazarReservaUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

final class ReservasController extends Controller
{
    public function __construct(
        private readonly ListarEspaciosReservablesUseCase $listarEspacios,
        private readonly ListarUnidadesReservablesUseCase $listarUnidades,
        private readonly ObtenerCalendarioEspacioUseCase $calendario,
        private readonly CrearReservaUseCase $crear,
        private readonly ListarMisReservasUseCase $misReservas,
        private readonly ListarReservasUseCase $listarReservas,
        private readonly AprobarReservaUseCase $aprobar,
        private readonly RechazarReservaUseCase $rechazar,
        private readonly CancelarReservaUseCase $cancelar,
        private readonly ActualizarPrecioReferenciaEspacioUseCase $precioReferencia,
        private readonly IniciarPagoReservaUseCase $iniciarPago,
        private readonly BloquearDiaReservaUseCase $bloquearDia,
        private readonly DesbloquearDiaReservaUseCase $desbloquearDia,
        private readonly ListarBloqueosReservaUseCase $listarBloqueos,
        private readonly AutorizadorCapacidades $autorizador,
    ) {}

    public function espacios(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'espacios' => array_map(
                fn (EspacioReservable $espacio): array => $this->serializarEspacio($espacio),
                $this->listarEspacios->execute($proyectoId),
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
                fn (UnidadReservable $unidad): array => [
                    'id' => $unidad->id(),
                    'identificador' => $unidad->identificador(),
                ],
                $this->listarUnidades->execute($this->usuarioId($request), $proyectoId),
            ),
        ]);
    }

    public function terminos(): JsonResponse
    {
        return response()->json([
            'version' => TerminosReserva::VERSION,
            'texto' => TerminosReserva::texto(),
        ]);
    }

    public function actualizarPrecioReferencia(
        ActualizarPrecioReferenciaRequest $request,
        string $id,
    ): JsonResponse {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $espacio = $this->precioReferencia->execute(
                espacioId: $id,
                proyectoId: $proyectoId,
                precioReferencia: (int) $request->validated('precio_referencia'),
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'espacio' => $this->serializarEspacio($espacio),
        ]);
    }

    public function pagar(Request $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $pago = $this->iniciarPago->execute(
                $id,
                $proyectoId,
                $this->usuarioId($request),
            );
        } catch (PagoReservaInvalidoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (PasarelaWebpayNoConfiguradaException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'pago_id' => $pago->pagoId(),
            'redirect_url' => url('/api/pagos/reservas/redirigir/'.$pago->token()),
            'monto' => $pago->monto(),
        ], 201);
    }

    public function calendario(CalendarioReservaRequest $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validated();
        $usuarioId = $this->usuarioId($request);
        $esGestor = $this->autorizador->puede($usuarioId, $proyectoId, 'reservas.gestionar');

        try {
            $resultado = $this->calendario->execute(
                espacioId: $id,
                proyectoId: $proyectoId,
                usuarioId: $usuarioId,
                anio: (int) $datos['anio'],
                mes: (int) $datos['mes'],
                esGestor: $esGestor,
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json($this->serializarCalendario($resultado, $usuarioId, $esGestor));
    }

    public function store(StoreReservaRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validated();

        try {
            $reserva = $this->crear->execute(
                proyectoId: $proyectoId,
                usuarioId: $this->usuarioId($request),
                espacioId: (string) $datos['instalacion_extra_id'],
                unidadPrincipalId: (string) $datos['unidad_principal_id'],
                fecha: (string) $datos['fecha'],
                cantidadPersonas: (int) $datos['cantidad_personas'],
                motivo: (string) $datos['motivo'],
                nombreResponsable: (string) $datos['nombre_responsable'],
                aceptaTerminos: (bool) $datos['acepta_terminos'],
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'reserva' => $this->serializarReserva($reserva, $this->usuarioId($request)),
        ], 201);
    }

    public function bloqueos(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validate([
            'espacio_id' => ['nullable', 'integer', 'min:1'],
            'activo' => ['nullable', 'boolean'],
        ]);

        return response()->json([
            'bloqueos' => array_map(
                fn (BloqueoReserva $bloqueo): array => $this->serializarBloqueo($bloqueo),
                $this->listarBloqueos->execute(
                    proyectoId: $proyectoId,
                    espacioId: isset($datos['espacio_id']) ? (string) $datos['espacio_id'] : null,
                    activo: array_key_exists('activo', $datos) ? (bool) $datos['activo'] : null,
                ),
            ),
        ]);
    }

    public function bloquear(StoreBloqueoReservaRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validated();

        try {
            $bloqueo = $this->bloquearDia->execute(
                proyectoId: $proyectoId,
                espacioId: (string) $datos['instalacion_extra_id'],
                fecha: (string) $datos['fecha'],
                motivo: (string) $datos['motivo'],
                usuarioId: $this->usuarioId($request),
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'bloqueo' => $this->serializarBloqueo($bloqueo),
        ], 201);
    }

    public function desbloquear(Request $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $bloqueo = $this->desbloquearDia->execute(
                id: $id,
                proyectoId: $proyectoId,
                usuarioId: $this->usuarioId($request),
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'bloqueo' => $this->serializarBloqueo($bloqueo),
        ]);
    }

    public function misReservas(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        return response()->json([
            'reservas' => $this->serializarLista(
                $this->misReservas->execute($this->usuarioId($request), $proyectoId),
                $this->usuarioId($request),
            ),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'estado' => ['nullable', Rule::enum(EstadoReserva::class)],
            'espacio_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return response()->json([
            'reservas' => $this->serializarLista(
                $this->listarReservas->execute(
                    proyectoId: $proyectoId,
                    fecha: isset($datos['fecha']) ? (string) $datos['fecha'] : null,
                    estado: isset($datos['estado']) ? EstadoReserva::from((string) $datos['estado']) : null,
                    espacioId: isset($datos['espacio_id']) ? (string) $datos['espacio_id'] : null,
                ),
                $this->usuarioId($request),
            ),
        ]);
    }

    public function aprobar(AprobarReservaRequest $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $reserva = $this->aprobar->execute(
                $id,
                $proyectoId,
                $this->usuarioId($request),
                (int) $request->validated('monto'),
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'reserva' => $this->serializarReserva($reserva, $this->usuarioId($request)),
        ]);
    }

    public function rechazar(RechazarReservaRequest $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $reserva = $this->rechazar->execute(
                id: $id,
                proyectoId: $proyectoId,
                gestorId: $this->usuarioId($request),
                motivoRechazo: (string) $request->validated('motivo'),
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'reserva' => $this->serializarReserva($reserva, $this->usuarioId($request)),
        ]);
    }

    public function cancelar(Request $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $reserva = $this->cancelar->execute($id, $proyectoId, $this->usuarioId($request));
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'reserva' => $this->serializarReserva($reserva, $this->usuarioId($request)),
        ]);
    }

    private function respuestaError(Throwable $exception): ?JsonResponse
    {
        $status = match (true) {
            $exception instanceof EspacioNoEncontradoException,
            $exception instanceof ReservaNoEncontradaException => 404,
            $exception instanceof AccionReservaNoPermitidaException => 403,
            $exception instanceof ReservaNoDisponibleException => 409,
            $exception instanceof PagoReservaInvalidoException,
            $exception instanceof ReservaInvalidaException => 422,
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
    private function serializarCalendario(
        CalendarioEspacio $calendario,
        string $usuarioId,
        bool $esGestor,
    ): array {
        return [
            'espacio' => $this->serializarEspacio($calendario->espacio()),
            'anio' => $calendario->anio(),
            'mes' => $calendario->mes(),
            'dias' => array_map(
                fn (DiaCalendario $dia): array => [
                    'fecha' => $dia->fecha(),
                    'estado' => $dia->estado()->value,
                    'estado_etiqueta' => $dia->estado()->etiqueta(),
                    'es_propia' => $dia->esPropia(),
                    'reserva' => $dia->reserva() === null
                        ? null
                        : $this->serializarReserva($dia->reserva(), $usuarioId),
                    'bloqueo' => $esGestor && $dia->bloqueo() !== null
                        ? $this->serializarBloqueo($dia->bloqueo())
                        : null,
                ],
                $calendario->dias(),
            ),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarBloqueo(BloqueoReserva $bloqueo): array
    {
        return [
            'id' => $bloqueo->id(),
            'instalacion_extra_id' => $bloqueo->espacioId(),
            'espacio_nombre' => $bloqueo->espacioNombre(),
            'fecha' => $bloqueo->fecha(),
            'motivo' => $bloqueo->motivo(),
            'activo' => $bloqueo->activo(),
            'creado_por_nombre' => $bloqueo->creadoPorNombre(),
            'creado_en' => $bloqueo->creadoEn(),
            'desbloqueado_por_nombre' => $bloqueo->desbloqueadoPorNombre(),
            'desbloqueado_en' => $bloqueo->desbloqueadoEn(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializarEspacio(EspacioReservable $espacio): array
    {
        return [
            'id' => $espacio->id(),
            'nombre' => $espacio->nombre(),
            'descripcion' => $espacio->descripcion(),
            'capacidad' => $espacio->capacidad(),
            'precio_referencia' => $espacio->precioReferencia(),
            'reservable' => $espacio->reservable(),
            'requiere_aprobacion' => $espacio->requiereAprobacion(),
            'dias_anticipacion' => $espacio->diasAnticipacion(),
            'imagen' => $espacio->imagen(),
            'atributos' => $espacio->atributos(),
        ];
    }

    /**
     * @param  Reserva[]  $reservas
     * @return array<int, array<string, mixed>>
     */
    private function serializarLista(array $reservas, string $usuarioId): array
    {
        return array_map(
            fn (Reserva $reserva): array => $this->serializarReserva($reserva, $usuarioId),
            $reservas,
        );
    }

    /** @return array<string, mixed> */
    private function serializarReserva(Reserva $reserva, string $usuarioId): array
    {
        $esPropia = $reserva->esDeUsuario($usuarioId);
        $futura = $reserva->fecha() > now()->format('Y-m-d');

        return [
            'id' => $reserva->id(),
            'proyecto_id' => $reserva->proyectoId(),
            'espacio_id' => $reserva->espacioId(),
            'espacio_nombre' => $reserva->espacioNombre(),
            'unidad_principal_id' => $reserva->unidadPrincipalId(),
            'unidad_identificador' => $reserva->unidadIdentificador(),
            'usuario_id' => $reserva->usuarioId(),
            'solicitante_nombre' => $reserva->solicitanteNombre(),
            'fecha' => $reserva->fecha(),
            'cantidad_personas' => $reserva->cantidadPersonas(),
            'motivo' => $reserva->motivo(),
            'nombre_responsable' => $reserva->nombreResponsable(),
            'estado' => $reserva->estado()->value,
            'estado_etiqueta' => $reserva->estado()->etiqueta(),
            'monto' => $reserva->monto(),
            'estado_pago' => $reserva->estadoPago()?->value,
            'estado_pago_etiqueta' => $reserva->estadoPago()?->etiqueta(),
            'pago_expira_en' => $reserva->pagoExpiraEn(),
            'pagado_en' => $reserva->pagadoEn(),
            'precio_referencia' => $reserva->precioReferencia(),
            'motivo_rechazo' => $reserva->motivoRechazo(),
            'decidido_por_nombre' => $reserva->decididoPorNombre(),
            'decidido_en' => $reserva->decididoEn(),
            'creado_en' => $reserva->creadoEn(),
            'es_propia' => $esPropia,
            'puede_pagar' => $esPropia
                && $reserva->puedePagar()
                && ! $reserva->pagoVencido(now()->toIso8601String()),
            'puede_cancelar' => $esPropia
                && $reserva->estado()->estaActiva()
                && ! $reserva->estaPagada()
                && $futura,
        ];
    }
}
