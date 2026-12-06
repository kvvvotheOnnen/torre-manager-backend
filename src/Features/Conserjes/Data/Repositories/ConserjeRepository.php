<?php

namespace Features\Conserjes\Data\Repositories;

use App\Models\ProyectoUsuario;
use App\Models\User;
use Features\Conserjes\Domain\Entities\Conserje;
use Features\Conserjes\Domain\Exceptions\ConserjeDuplicadoException;
use Features\Conserjes\Domain\Exceptions\ConserjeInvalidoException;
use Features\Conserjes\Domain\Exceptions\ConserjeNoEncontradoException;
use Features\Conserjes\Domain\Repositories\ConserjeRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class ConserjeRepository implements ConserjeRepositoryInterface
{
    public function listarPorProyecto(string $proyectoId): array
    {
        return ProyectoUsuario::query()
            ->with('usuario')
            ->where('proyecto_id', $proyectoId)
            ->where('rol', 'conserje')
            ->orderByRaw("case when estado = 'activo' then 0 else 1 end")
            ->orderBy('id')
            ->get()
            ->filter(fn (ProyectoUsuario $membresia) => $membresia->usuario !== null)
            ->map(fn (ProyectoUsuario $membresia) => $this->toEntity($membresia))
            ->values()
            ->all();
    }

    public function buscarPorEmail(string $email): ?Conserje
    {
        $usuario = User::query()->where('email', $email)->first();

        if ($usuario === null) {
            return null;
        }

        return new Conserje(
            usuarioId: (string) $usuario->getKey(),
            nombre: (string) $usuario->nombre,
            correo: (string) $usuario->email,
            rut: $usuario->rut,
            estado: '',
        );
    }

    public function existeRut(string $rut): bool
    {
        return User::query()->where('rut', $rut)->exists();
    }

    public function crearConMembresia(
        string $proyectoId,
        string $nombre,
        string $email,
        string $password,
        string $rut,
    ): Conserje {
        try {
            return DB::transaction(function () use (
                $proyectoId,
                $nombre,
                $email,
                $password,
                $rut,
            ): Conserje {
                $usuario = User::query()->create([
                    'nombre' => $nombre,
                    'email' => $email,
                    'password' => $password,
                    'rol' => 'conserje',
                    'proyecto_id' => null,
                    'rut' => $rut,
                ]);

                $usuario->proyectos()->attach($proyectoId, [
                    'rol' => 'conserje',
                    'estado' => 'activo',
                ]);

                return new Conserje(
                    usuarioId: (string) $usuario->getKey(),
                    nombre: (string) $usuario->nombre,
                    correo: (string) $usuario->email,
                    rut: $usuario->rut,
                    estado: 'activo',
                );
            });
        } catch (QueryException $exception) {
            if ($this->esConflictoDeUnicidad($exception)) {
                throw ConserjeDuplicadoException::porqueEmailYaExiste();
            }

            throw $exception;
        }
    }

    public function vincularExistente(string $proyectoId, string $usuarioId): Conserje
    {
        $usuario = User::query()->find($usuarioId);

        if ($usuario === null) {
            throw ConserjeNoEncontradoException::porqueNoExiste();
        }

        $membresia = ProyectoUsuario::query()
            ->where('proyecto_id', $proyectoId)
            ->where('usuario_id', $usuarioId)
            ->first();

        if ($membresia === null) {
            $membresia = ProyectoUsuario::query()->create([
                'proyecto_id' => $proyectoId,
                'usuario_id' => $usuarioId,
                'rol' => 'conserje',
                'estado' => 'activo',
            ]);
        } else {
            if ($membresia->rol !== 'conserje') {
                throw ConserjeInvalidoException::porqueMembresiaTieneOtroRol();
            }

            if ($membresia->estado !== 'activo') {
                $membresia->update(['estado' => 'activo']);
            }
        }

        return new Conserje(
            usuarioId: (string) $usuario->getKey(),
            nombre: (string) $usuario->nombre,
            correo: (string) $usuario->email,
            rut: $usuario->rut,
            estado: (string) $membresia->estado,
        );
    }

    public function cambiarEstadoMembresia(
        string $proyectoId,
        string $usuarioId,
        string $estado,
    ): Conserje {
        $membresia = ProyectoUsuario::query()
            ->with('usuario')
            ->where('proyecto_id', $proyectoId)
            ->where('usuario_id', $usuarioId)
            ->first();

        if ($membresia === null || $membresia->usuario === null) {
            throw ConserjeNoEncontradoException::porqueNoExiste();
        }

        if ($membresia->rol !== 'conserje') {
            throw ConserjeInvalidoException::porqueMembresiaTieneOtroRol();
        }

        $membresia->update(['estado' => $estado]);

        return $this->toEntity($membresia->refresh());
    }

    public function rolMembresia(string $proyectoId, string $usuarioId): ?string
    {
        return ProyectoUsuario::query()
            ->where('proyecto_id', $proyectoId)
            ->where('usuario_id', $usuarioId)
            ->value('rol');
    }

    public function estadoMembresia(string $proyectoId, string $usuarioId): ?string
    {
        return ProyectoUsuario::query()
            ->where('proyecto_id', $proyectoId)
            ->where('usuario_id', $usuarioId)
            ->value('estado');
    }

    private function toEntity(ProyectoUsuario $membresia): Conserje
    {
        return new Conserje(
            usuarioId: (string) $membresia->usuario_id,
            nombre: (string) $membresia->usuario?->nombre,
            correo: (string) $membresia->usuario?->email,
            rut: $membresia->usuario?->rut,
            estado: (string) $membresia->estado,
        );
    }

    private function esConflictoDeUnicidad(QueryException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['23000', '23505'], true);
    }
}
