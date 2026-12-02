<?php

namespace App\Http\Middleware;

use Closure;
use Features\Dashboard\Domain\Contracts\AutorizadorCapacidades;
use Features\Dashboard\Domain\Contracts\VerificadorModulo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige al menos una de las capacidades indicadas dentro del proyecto activo.
 *
 * Se usa para pantallas compartidas entre roles con permisos distintos, por
 * ejemplo el calendario de reservas, visible para quien solicita y para quien
 * gestiona. Cada capacidad se evalúa con su módulo correspondiente.
 */
final class EnsureAlgunaCapacidad
{
    public function __construct(
        private readonly AutorizadorCapacidades $autorizador,
        private readonly VerificadorModulo $verificadorModulo,
    ) {}

    public function handle(Request $request, Closure $next, string ...$capacidades): Response
    {
        $usuario = $request->user();

        if ($usuario === null) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $proyectoId = $request->header('X-Proyecto-Id') ?? $request->input('proyecto_id');

        if ($proyectoId === null || $proyectoId === '') {
            return response()->json(['message' => 'Proyecto no encontrado.'], 404);
        }

        $usuarioId = (string) $usuario->getAuthIdentifier();
        $proyectoId = (string) $proyectoId;

        foreach ($capacidades as $capacidad) {
            if (! $this->autorizador->puede($usuarioId, $proyectoId, $capacidad)) {
                continue;
            }

            $moduloId = $this->moduloDeCapacidad($capacidad);

            if ($moduloId !== null
                && ! $this->verificadorModulo->estaHabilitado($usuarioId, $proyectoId, $moduloId)) {
                Log::warning('Acceso denegado a módulo deshabilitado', [
                    'proyecto_id' => $proyectoId,
                    'modulo' => $moduloId,
                    'ruta' => $request->path(),
                ]);

                continue;
            }

            return $next($request);
        }

        return response()->json(['message' => 'No tienes permisos para realizar esta acción.'], 403);
    }

    private function moduloDeCapacidad(string $capacidad): ?string
    {
        /** @var array<string, array<int, string>> $mapa */
        $mapa = config('modulos.capacidades', []);

        foreach ($mapa as $modulo => $capacidades) {
            if (in_array($capacidad, $capacidades, true)) {
                return $modulo;
            }
        }

        return null;
    }
}
