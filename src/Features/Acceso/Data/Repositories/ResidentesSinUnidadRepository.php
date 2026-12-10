<?php

namespace Features\Acceso\Data\Repositories;

use App\Models\User;
use Features\Acceso\Domain\Entities\ResidenteSinUnidad;
use Features\Acceso\Domain\Repositories\ResidentesSinUnidadRepositoryInterface;
use Features\Auth\Domain\Entities\Rol;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ResidentesSinUnidadRepository implements ResidentesSinUnidadRepositoryInterface
{
    /** @return ResidenteSinUnidad[] */
    public function buscarPorEmail(string $emailPrefijo, int $limite = 25): array
    {
        $prefijo = mb_strtolower(trim($emailPrefijo));

        if ($prefijo === '') {
            return [];
        }

        return $this->consultaCandidatos()
            ->whereRaw('LOWER(usuarios.email) LIKE ?', [$prefijo.'%'])
            ->orderBy('usuarios.email')
            ->limit(max(1, min(50, $limite)))
            ->get()
            ->map(fn (User $usuario): ResidenteSinUnidad => $this->aEntidad($usuario))
            ->all();
    }

    public function esCandidato(string $usuarioId): bool
    {
        return $this->consultaCandidatos()
            ->whereKey($usuarioId)
            ->exists();
    }

    public function tieneVinculoActivoGlobal(string $usuarioId): bool
    {
        return DB::table('unidad_usuario')
            ->where('usuario_id', $usuarioId)
            ->where('es_actual', true)
            ->exists();
    }

    public function bloquearUsuario(string $usuarioId): bool
    {
        return DB::table('usuarios')
            ->where('id', $usuarioId)
            ->lockForUpdate()
            ->first() !== null;
    }

    private function consultaCandidatos(): Builder
    {
        return User::query()
            ->whereIn('usuarios.rol', [
                Rol::Residente->value,
                Rol::Propietario->value,
            ])
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('unidad_usuario')
                    ->whereColumn('unidad_usuario.usuario_id', 'usuarios.id')
                    ->where('unidad_usuario.es_actual', true);
            })
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('proyecto_usuario')
                    ->whereColumn('proyecto_usuario.usuario_id', 'usuarios.id')
                    ->where('proyecto_usuario.estado', 'activo')
                    ->whereIn('proyecto_usuario.rol', [
                        Rol::Administrador->value,
                        Rol::Conserje->value,
                    ]);
            });
    }

    private function aEntidad(User $usuario): ResidenteSinUnidad
    {
        return new ResidenteSinUnidad(
            usuarioId: (string) $usuario->getKey(),
            nombre: (string) $usuario->nombre,
            email: (string) $usuario->email,
            rut: $usuario->rut !== null ? (string) $usuario->rut : null,
            rol: (string) $usuario->rol,
        );
    }
}
