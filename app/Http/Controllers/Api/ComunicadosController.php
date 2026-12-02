<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comunicados\StoreComunicadoRequest;
use Features\Archivos\Domain\Contracts\AlmacenArchivos;
use Features\Comunicados\Domain\Entities\CategoriaComunicado;
use Features\Comunicados\Domain\Entities\Comunicado;
use Features\Comunicados\Domain\Entities\DestinatariosComunicado;
use Features\Comunicados\Domain\Entities\EstadoComunicado;
use Features\Comunicados\Domain\Entities\TipoComunicado;
use Features\Comunicados\Domain\Exceptions\AccionComunicadoNoPermitidaException;
use Features\Comunicados\Domain\Exceptions\ComunicadoInvalidoException;
use Features\Comunicados\Domain\Exceptions\ComunicadoNoEncontradoException;
use Features\Comunicados\Domain\UseCases\CrearComunicadoUseCase;
use Features\Comunicados\Domain\UseCases\EliminarComunicadoUseCase;
use Features\Comunicados\Domain\UseCases\ListarAlertasActivasUseCase;
use Features\Comunicados\Domain\UseCases\ListarHistorialComunicadosUseCase;
use Features\Comunicados\Domain\UseCases\ListarNoticiasUseCase;
use Features\Comunicados\Domain\UseCases\ResolverComunicadoUseCase;
use Features\Dashboard\Domain\Contracts\AutorizadorCapacidades;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

final class ComunicadosController extends Controller
{
    public function __construct(
        private readonly ListarAlertasActivasUseCase $listarAlertas,
        private readonly ListarNoticiasUseCase $listarNoticias,
        private readonly ListarHistorialComunicadosUseCase $listarHistorial,
        private readonly CrearComunicadoUseCase $crear,
        private readonly ResolverComunicadoUseCase $resolver,
        private readonly EliminarComunicadoUseCase $eliminar,
        private readonly AutorizadorCapacidades $autorizador,
        private readonly AlmacenArchivos $almacen,
    ) {}

    public function activos(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $esGestor = $this->esGestor($request, $proyectoId);

        return response()->json([
            'alertas' => $this->serializarLista(
                $this->listarAlertas->execute($proyectoId, $this->usuarioId($request), $esGestor),
                $esGestor,
            ),
        ]);
    }

    public function noticias(Request $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validate([
            'categoria' => ['nullable', Rule::enum(CategoriaComunicado::class)],
        ]);

        $esGestor = $this->esGestor($request, $proyectoId);
        $categoria = isset($datos['categoria'])
            ? CategoriaComunicado::from((string) $datos['categoria'])
            : null;

        return response()->json([
            'noticias' => $this->serializarLista(
                $this->listarNoticias->execute(
                    $proyectoId,
                    $this->usuarioId($request),
                    $esGestor,
                    $categoria,
                ),
                $esGestor,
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
            'comunicados' => $this->serializarLista(
                $this->listarHistorial->execute($proyectoId, $this->usuarioId($request)),
                true,
            ),
        ]);
    }

    public function store(StoreComunicadoRequest $request): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        $datos = $request->validated();
        $ruta = null;

        try {
            $archivo = $request->file('archivo');

            if ($archivo !== null) {
                $ruta = $this->almacen->guardar(
                    $archivo->get(),
                    $archivo->getClientOriginalName(),
                    "comunicados/{$proyectoId}",
                );
            }

            $comunicado = $this->crear->execute(
                proyectoId: $proyectoId,
                autorId: $this->usuarioId($request),
                tipo: TipoComunicado::from((string) $datos['tipo']),
                titulo: (string) $datos['titulo'],
                mensaje: (string) $datos['mensaje'],
                categoria: CategoriaComunicado::from((string) $datos['categoria']),
                destinatarios: DestinatariosComunicado::from((string) $datos['destinatarios']),
                archivoRuta: $ruta,
                archivoNombre: $archivo?->getClientOriginalName(),
                archivoMime: $archivo?->getMimeType(),
            );
        } catch (Throwable $exception) {
            if ($ruta !== null) {
                $this->almacen->eliminar($ruta);
            }

            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'comunicado' => $this->serializar($comunicado, true),
        ], 201);
    }

    public function resolver(Request $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $comunicado = $this->resolver->execute(
                $id,
                $proyectoId,
                $this->usuarioId($request),
            );
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json([
            'comunicado' => $this->serializar($comunicado, true),
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $proyectoId = $this->proyectoId($request);

        if ($proyectoId === null) {
            return $this->proyectoSinEncontrar();
        }

        try {
            $this->eliminar->execute($id, $proyectoId);
        } catch (Throwable $exception) {
            return $this->respuestaError($exception) ?? throw $exception;
        }

        return response()->json(['message' => 'Comunicado eliminado.']);
    }

    private function respuestaError(Throwable $exception): ?JsonResponse
    {
        $status = match (true) {
            $exception instanceof ComunicadoNoEncontradoException => 404,
            $exception instanceof AccionComunicadoNoPermitidaException => 403,
            $exception instanceof ComunicadoInvalidoException => 422,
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

    private function esGestor(Request $request, string $proyectoId): bool
    {
        return $this->autorizador->puede(
            $this->usuarioId($request),
            $proyectoId,
            'alertas.publicar',
        );
    }

    private function proyectoSinEncontrar(): JsonResponse
    {
        return response()->json(['message' => 'Proyecto no encontrado.'], 404);
    }

    /**
     * @param  Comunicado[]  $comunicados
     * @return array<int, array<string, mixed>>
     */
    private function serializarLista(array $comunicados, bool $esGestor): array
    {
        return array_map(
            fn (Comunicado $comunicado): array => $this->serializar($comunicado, $esGestor),
            $comunicados,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(Comunicado $comunicado, bool $esGestor): array
    {
        $metricas = $comunicado->metricas();

        return [
            'id' => $comunicado->id(),
            'proyecto_id' => $comunicado->proyectoId(),
            'tipo' => $comunicado->tipo()->value,
            'tipo_etiqueta' => $comunicado->tipo()->etiqueta(),
            'titulo' => $comunicado->titulo(),
            'mensaje' => $comunicado->mensaje(),
            'categoria' => $comunicado->categoria()->value,
            'categoria_etiqueta' => $comunicado->categoria()->etiqueta(),
            'destinatarios' => $comunicado->destinatarios()->value,
            'destinatarios_etiqueta' => $comunicado->destinatarios()->etiqueta(),
            'estado' => $comunicado->estado()->value,
            'estado_etiqueta' => $comunicado->estado()->etiqueta(),
            'archivo_url' => $comunicado->archivoUrl(),
            'archivo_nombre' => $comunicado->archivoNombre(),
            'archivo_mime' => $comunicado->archivoMime(),
            'requiere_confirmacion' => $comunicado->requiereConfirmacion(),
            'autor_id' => $comunicado->autorId(),
            'autor_nombre' => $comunicado->autorNombre(),
            'creado_en' => $comunicado->creadoEn(),
            'resuelto_en' => $comunicado->resueltoEn(),
            'puede_resolver' => $comunicado->tipo() === TipoComunicado::Alerta
                && $comunicado->estado() === EstadoComunicado::Activa,
            'puede_eliminar' => $comunicado->tipo() === TipoComunicado::Noticia,
            'metricas' => $esGestor && $metricas !== null
                ? [
                    'total_unidades' => $metricas->totalUnidades(),
                    'unidades_leidas' => $metricas->unidadesLeidas(),
                    'porcentaje' => $metricas->porcentaje(),
                ]
                : null,
        ];
    }
}
