<?php

namespace Features\Paqueteria\Data\Repositories;

use App\Models\Paquete;
use App\Models\UnidadUsuario;
use Features\Archivos\Domain\Contracts\AlmacenArchivos;
use Features\Paqueteria\Data\Models\PaqueteDto;
use Features\Paqueteria\Domain\Entities\Paquete as PaqueteEntity;
use Features\Paqueteria\Domain\Exceptions\PaqueteNoEncontradoException;
use Features\Paqueteria\Domain\Exceptions\PaqueteYaRetiradoException;
use Features\Paqueteria\Domain\Repositories\PaqueteriaRepositoryInterface;

final class PaqueteriaRepository implements PaqueteriaRepositoryInterface
{
    public function __construct(private readonly AlmacenArchivos $almacen) {}

    public function registrar(array $datos): PaqueteEntity
    {
        $paquete = Paquete::query()->create([
            'proyecto_id' => $datos['proyecto_id'],
            'unidad_principal_id' => $datos['unidad_principal_id'] ?? null,
            'residente_id' => $datos['residente_id'] ?? null,
            'descripcion' => $datos['descripcion'],
            'remitente' => $datos['remitente'] ?? null,
            'foto_path' => $datos['foto_path'] ?? null,
            'fecha_recepcion' => now(),
            'estado' => 'pendiente',
            'registrado_por' => $datos['registrado_por'],
        ]);

        $paquete->load('unidadPrincipal');

        return PaqueteDto::fromModel($paquete)->toEntity();
    }

    public function obtenerPorId(string $paqueteId): ?PaqueteEntity
    {
        $paquete = Paquete::query()
            ->with('unidadPrincipal')
            ->find($paqueteId);

        return $paquete !== null ? PaqueteDto::fromModel($paquete)->toEntity() : null;
    }

    public function listarDelProyecto(string $proyectoId): array
    {
        return Paquete::query()
            ->with(['unidadPrincipal', 'residente', 'registradoPor'])
            ->where('proyecto_id', $proyectoId)
            ->orderByDesc('fecha_recepcion')
            ->get()
            ->map(fn (Paquete $p) => PaqueteDto::fromModel($p)->toEntity())
            ->all();
    }

    public function listarDelResidente(string $usuarioId, string $proyectoId): array
    {
        // Solo vínculos vigentes: quien dejó una unidad no ve los paquetes
        // que llegan para sus nuevos ocupantes.
        $unidades = UnidadUsuario::query()
            ->where('usuario_id', $usuarioId)
            ->where('es_actual', true)
            ->pluck('unidad_principal_id')
            ->all();

        return Paquete::query()
            ->with(['unidadPrincipal', 'registradoPor'])
            ->where('proyecto_id', $proyectoId)
            ->where(function ($query) use ($usuarioId, $unidades): void {
                $query->where('residente_id', $usuarioId);
                if ($unidades !== []) {
                    $query->orWhereIn('unidad_principal_id', $unidades);
                }
            })
            ->orderByDesc('fecha_recepcion')
            ->get()
            ->map(fn (Paquete $p) => PaqueteDto::fromModel($p)->toEntity())
            ->all();
    }

    public function contarPendientes(string $proyectoId): int
    {
        return Paquete::query()
            ->where('proyecto_id', $proyectoId)
            ->where('estado', 'pendiente')
            ->count();
    }

    public function marcarRetirado(string $paqueteId, string $retiradoPorNombre): PaqueteEntity
    {
        $paquete = Paquete::query()->find($paqueteId);

        if ($paquete === null) {
            throw PaqueteNoEncontradoException::becausePackageIsMissing();
        }

        $paquete->update([
            'estado' => 'retirado',
            'fecha_retiro' => now(),
            'retirado_por_nombre' => $retiradoPorNombre,
        ]);

        $paquete->load('unidadPrincipal');

        return PaqueteDto::fromModel($paquete->fresh())->toEntity();
    }

    public function reasignarUnidadDePaquetesPendientes(
        string $proyectoId,
        string $usuarioId,
        string $unidadOrigenId,
        string $unidadDestinoId,
    ): array {
        $ids = Paquete::query()
            ->where('proyecto_id', $proyectoId)
            ->where('residente_id', $usuarioId)
            ->where('unidad_principal_id', $unidadOrigenId)
            ->where('estado', 'pendiente')
            ->pluck('id')
            ->map(static fn ($id): string => (string) $id)
            ->all();

        if ($ids === []) {
            return [];
        }

        Paquete::query()
            ->whereIn('id', $ids)
            ->update([
                'unidad_principal_id' => $unidadDestinoId,
                'updated_at' => now(),
            ]);

        return $ids;
    }

    public function actualizar(string $paqueteId, array $datos): PaqueteEntity
    {
        $paquete = Paquete::query()->find($paqueteId);

        if ($paquete === null) {
            throw PaqueteNoEncontradoException::becausePackageIsMissing();
        }

        if ($paquete->estado === 'retirado') {
            throw PaqueteYaRetiradoException::becausePackageIsAlreadyPickedUp();
        }

        $fotoAnterior = $paquete->foto_path;
        $campos = [];
        if (array_key_exists('descripcion', $datos)) {
            $campos['descripcion'] = $datos['descripcion'];
        }
        if (array_key_exists('remitente', $datos)) {
            $campos['remitente'] = $datos['remitente'];
        }
        if (array_key_exists('residente_id', $datos)) {
            $campos['residente_id'] = $datos['residente_id'];
        }
        if (array_key_exists('unidad_principal_id', $datos)) {
            $campos['unidad_principal_id'] = $datos['unidad_principal_id'];
        }
        if (array_key_exists('foto_path', $datos) && $datos['foto_path'] !== null) {
            $campos['foto_path'] = $datos['foto_path'];
        }

        if ($campos !== []) {
            $paquete->update($campos);
        }

        if (isset($campos['foto_path']) && $fotoAnterior !== null) {
            $this->almacen->eliminar($fotoAnterior);
        }

        $paquete->load('unidadPrincipal');

        return PaqueteDto::fromModel($paquete->fresh())->toEntity();
    }
}
