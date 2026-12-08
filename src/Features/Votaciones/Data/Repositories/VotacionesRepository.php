<?php

namespace Features\Votaciones\Data\Repositories;

use App\Models\Votacion as VotacionModel;
use App\Models\VotacionOpcion as VotacionOpcionModel;
use App\Models\VotacionVoto as VotacionVotoModel;
use Features\Votaciones\Domain\Entities\EstadoVotacion;
use Features\Votaciones\Domain\Entities\OpcionVotacion;
use Features\Votaciones\Domain\Entities\ResultadoOpcion;
use Features\Votaciones\Domain\Entities\ResumenVotaciones;
use Features\Votaciones\Domain\Entities\Votacion;
use Features\Votaciones\Domain\Exceptions\VotacionNoEncontradaException;
use Features\Votaciones\Domain\Exceptions\VotoDuplicadoException;
use Features\Votaciones\Domain\Repositories\VotacionesRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class VotacionesRepository implements VotacionesRepositoryInterface
{
    public function listar(string $proyectoId, ?EstadoVotacion $estado = null): array
    {
        $votaciones = VotacionModel::query()
            ->where('proyecto_id', $proyectoId)
            ->with(['opciones' => fn ($query) => $query->withCount('votos')])
            ->withCount('votos')
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VotacionModel $modelo) => $this->aEntidad($modelo))
            ->all();

        if ($estado === null) {
            return $votaciones;
        }

        return array_values(
            array_filter(
                $votaciones,
                static fn (Votacion $votacion): bool => $votacion->estado() === $estado,
            ),
        );
    }

    public function obtenerResumen(string $proyectoId): ResumenVotaciones
    {
        $hoy = now()->timezone('America/Santiago')->toDateString();

        $activas = VotacionModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->whereDate('fecha_fin', '>=', $hoy)
            ->count();

        $programadas = VotacionModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereDate('fecha_inicio', '>', $hoy)
            ->count();

        $cerradas = VotacionModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereDate('fecha_fin', '<', $hoy)
            ->count();

        $totalVotos = VotacionVotoModel::query()
            ->whereHas('votacion', fn ($query) => $query->where('proyecto_id', $proyectoId))
            ->count();

        return new ResumenVotaciones(
            activas: $activas,
            programadas: $programadas,
            cerradas: $cerradas,
            totalVotos: $totalVotos,
        );
    }

    public function obtener(string $id, string $proyectoId): Votacion
    {
        $modelo = VotacionModel::query()
            ->where('id', $id)
            ->where('proyecto_id', $proyectoId)
            ->with(['opciones' => fn ($query) => $query->withCount('votos')])
            ->withCount('votos')
            ->first();

        if ($modelo === null) {
            throw VotacionNoEncontradaException::porqueNoExiste();
        }

        return $this->aEntidad($modelo);
    }

    public function crear(string $proyectoId, string $usuarioId, array $datos): Votacion
    {
        $id = DB::transaction(function () use ($proyectoId, $usuarioId, $datos): string {
            $modelo = VotacionModel::query()->create([
                'proyecto_id' => $proyectoId,
                'titulo' => $datos['titulo'],
                'descripcion' => $datos['descripcion'],
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin' => $datos['fecha_fin'],
                'created_by' => $usuarioId,
            ]);

            foreach (array_values($datos['opciones']) as $indice => $etiqueta) {
                VotacionOpcionModel::query()->create([
                    'votacion_id' => $modelo->getKey(),
                    'etiqueta' => $etiqueta,
                    'orden' => $indice + 1,
                ]);
            }

            return (string) $modelo->getKey();
        });

        return $this->obtener($id, $proyectoId);
    }

    public function opcionDeVoto(string $votacionId, string $usuarioId): ?string
    {
        $opcionId = VotacionVotoModel::query()
            ->where('votacion_id', $votacionId)
            ->where('usuario_id', $usuarioId)
            ->value('opcion_id');

        return $opcionId === null ? null : (string) $opcionId;
    }

    public function opcionPertenece(string $votacionId, string $opcionId): bool
    {
        return VotacionOpcionModel::query()
            ->where('id', $opcionId)
            ->where('votacion_id', $votacionId)
            ->exists();
    }

    public function votar(string $votacionId, string $opcionId, string $usuarioId): void
    {
        try {
            VotacionVotoModel::query()->create([
                'votacion_id' => $votacionId,
                'opcion_id' => $opcionId,
                'usuario_id' => $usuarioId,
            ]);
        } catch (QueryException $exception) {
            $mensaje = $exception->getMessage();

            if (str_contains($mensaje, 'votacion_votos_votacion_id_usuario_id_unique')
                || str_contains($mensaje, 'UNIQUE constraint failed: votacion_votos')) {
                throw VotoDuplicadoException::porqueYaVoto();
            }

            throw $exception;
        }
    }

    private function aEntidad(VotacionModel $modelo): Votacion
    {
        $opciones = $modelo->opciones
            ->map(fn (VotacionOpcionModel $opcion) => new OpcionVotacion(
                id: (string) $opcion->getKey(),
                etiqueta: (string) $opcion->etiqueta,
                orden: (int) $opcion->orden,
            ))
            ->all();

        $totalVotos = (int) $modelo->votos_count;

        $resultados = $modelo->opciones
            ->map(function (VotacionOpcionModel $opcion) use ($totalVotos): ResultadoOpcion {
                return new ResultadoOpcion(
                    opcionId: (string) $opcion->getKey(),
                    etiqueta: (string) $opcion->etiqueta,
                    votos: (int) $opcion->votos_count,
                    totalVotos: $totalVotos,
                );
            })
            ->all();

        $fechaInicio = $modelo->fecha_inicio->toDateString();
        $fechaFin = $modelo->fecha_fin->toDateString();

        return new Votacion(
            id: (string) $modelo->getKey(),
            proyectoId: (string) $modelo->proyecto_id,
            titulo: (string) $modelo->titulo,
            descripcion: (string) $modelo->descripcion,
            fechaInicio: $fechaInicio,
            fechaFin: $fechaFin,
            estado: EstadoVotacion::calcular($fechaInicio, $fechaFin),
            opciones: $opciones,
            resultados: $resultados,
            totalVotos: $totalVotos,
            puedeVotar: false,
            yaVoto: false,
            miOpcionId: null,
            creadoEn: $modelo->created_at?->toIso8601String(),
        );
    }
}
