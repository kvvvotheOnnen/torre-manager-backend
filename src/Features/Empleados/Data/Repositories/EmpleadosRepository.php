<?php

namespace Features\Empleados\Data\Repositories;

use App\Models\Empleado as EmpleadoModel;
use App\Models\EmpleadoHistorial as EmpleadoHistorialModel;
use DateTimeInterface;
use Features\Empleados\Domain\Entities\Empleado;
use Features\Empleados\Domain\Entities\EmpleadoHistorial;
use Features\Empleados\Domain\Entities\TipoAccionEmpleado;
use Features\Empleados\Domain\Exceptions\EmpleadoNoEncontradoException;
use Features\Empleados\Domain\Repositories\EmpleadosRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class EmpleadosRepository implements EmpleadosRepositoryInterface
{
    public function listar(string $proyectoId): array
    {
        return EmpleadoModel::query()
            ->where('proyecto_id', $proyectoId)
            ->orderBy('nombre_completo')
            ->get()
            ->map(fn (EmpleadoModel $modelo) => $this->aEntidad($modelo))
            ->all();
    }

    public function obtener(string $id, string $proyectoId): Empleado
    {
        return $this->aEntidad($this->buscarModelo($id, $proyectoId));
    }

    public function crear(string $proyectoId, string $usuarioId, array $datos): Empleado
    {
        return DB::transaction(function () use ($proyectoId, $usuarioId, $datos): Empleado {
            $modelo = EmpleadoModel::query()->create([
                'proyecto_id' => $proyectoId,
                'nombre_completo' => $datos['nombre_completo'],
                'ocupacion' => $datos['ocupacion'],
                'rut' => $datos['rut'],
                'telefono' => $datos['telefono'],
                'telefono_emergencia' => $datos['telefono_emergencia'],
                'sueldo_bruto' => null,
                'created_by' => $usuarioId,
                'updated_by' => $usuarioId,
            ]);

            $this->registrarHistorial(
                proyectoId: $proyectoId,
                empleadoId: (string) $modelo->getKey(),
                empleadoNombre: (string) $modelo->nombre_completo,
                empleadoRut: (string) $modelo->rut,
                accion: TipoAccionEmpleado::Creado,
                sueldoAnterior: null,
                sueldoNuevo: null,
                usuarioId: $usuarioId,
            );

            return $this->aEntidad($modelo);
        });
    }

    public function actualizarSueldo(
        string $id,
        string $proyectoId,
        string $usuarioId,
        int $sueldoBruto,
    ): Empleado {
        return DB::transaction(function () use (
            $id,
            $proyectoId,
            $usuarioId,
            $sueldoBruto,
        ): Empleado {
            $modelo = $this->buscarModelo($id, $proyectoId);
            $sueldoAnterior = $modelo->sueldo_bruto;

            $modelo->fill([
                'sueldo_bruto' => $sueldoBruto,
                'updated_by' => $usuarioId,
            ]);
            $modelo->save();

            $this->registrarHistorial(
                proyectoId: $proyectoId,
                empleadoId: (string) $modelo->getKey(),
                empleadoNombre: (string) $modelo->nombre_completo,
                empleadoRut: (string) $modelo->rut,
                accion: TipoAccionEmpleado::SueldoActualizado,
                sueldoAnterior: $sueldoAnterior,
                sueldoNuevo: $sueldoBruto,
                usuarioId: $usuarioId,
            );

            return $this->aEntidad($modelo);
        });
    }

    public function eliminar(string $id, string $proyectoId, string $usuarioId): void
    {
        DB::transaction(function () use ($id, $proyectoId, $usuarioId): void {
            $modelo = $this->buscarModelo($id, $proyectoId);
            $nombre = (string) $modelo->nombre_completo;
            $rut = (string) $modelo->rut;
            $sueldo = $modelo->sueldo_bruto;

            $modelo->delete();

            $this->registrarHistorial(
                proyectoId: $proyectoId,
                empleadoId: null,
                empleadoNombre: $nombre,
                empleadoRut: $rut,
                accion: TipoAccionEmpleado::Eliminado,
                sueldoAnterior: $sueldo,
                sueldoNuevo: null,
                usuarioId: $usuarioId,
            );
        });
    }

    public function listarHistorial(string $proyectoId, int $limite = 100): array
    {
        return EmpleadoHistorialModel::query()
            ->with('usuario')
            ->where('proyecto_id', $proyectoId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limite)
            ->get()
            ->map(fn (EmpleadoHistorialModel $modelo) => $this->aEntidadHistorial($modelo))
            ->all();
    }

    public function existeRut(string $proyectoId, string $rut): bool
    {
        return EmpleadoModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('rut', $rut)
            ->exists();
    }

    private function buscarModelo(string $id, string $proyectoId): EmpleadoModel
    {
        $modelo = EmpleadoModel::query()
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->first();

        if ($modelo === null) {
            throw EmpleadoNoEncontradoException::porqueNoExiste();
        }

        return $modelo;
    }

    private function registrarHistorial(
        string $proyectoId,
        ?string $empleadoId,
        string $empleadoNombre,
        string $empleadoRut,
        TipoAccionEmpleado $accion,
        ?int $sueldoAnterior,
        ?int $sueldoNuevo,
        string $usuarioId,
    ): void {
        EmpleadoHistorialModel::query()->create([
            'proyecto_id' => $proyectoId,
            'empleado_id' => $empleadoId,
            'empleado_nombre' => $empleadoNombre,
            'empleado_rut' => $empleadoRut,
            'accion' => $accion->value,
            'sueldo_anterior' => $sueldoAnterior,
            'sueldo_nuevo' => $sueldoNuevo,
            'usuario_id' => $usuarioId,
        ]);
    }

    private function aEntidad(EmpleadoModel $modelo): Empleado
    {
        return new Empleado(
            id: (string) $modelo->getKey(),
            proyectoId: (string) $modelo->proyecto_id,
            nombreCompleto: (string) $modelo->nombre_completo,
            ocupacion: (string) ($modelo->ocupacion ?? ''),
            rut: (string) $modelo->rut,
            telefono: (string) $modelo->telefono,
            telefonoEmergencia: (string) $modelo->telefono_emergencia,
            sueldoBruto: $modelo->sueldo_bruto === null ? null : (int) $modelo->sueldo_bruto,
            creadoEn: $modelo->created_at?->format(DateTimeInterface::ATOM) ?? '',
            actualizadoEn: $modelo->updated_at?->format(DateTimeInterface::ATOM) ?? '',
        );
    }

    private function aEntidadHistorial(EmpleadoHistorialModel $modelo): EmpleadoHistorial
    {
        return new EmpleadoHistorial(
            id: (string) $modelo->getKey(),
            empleadoId: $modelo->empleado_id === null ? null : (string) $modelo->empleado_id,
            empleadoNombre: (string) $modelo->empleado_nombre,
            empleadoRut: (string) $modelo->empleado_rut,
            accion: TipoAccionEmpleado::tryFrom((string) $modelo->accion) ?? TipoAccionEmpleado::Creado,
            sueldoAnterior: $modelo->sueldo_anterior === null ? null : (int) $modelo->sueldo_anterior,
            sueldoNuevo: $modelo->sueldo_nuevo === null ? null : (int) $modelo->sueldo_nuevo,
            usuarioNombre: $modelo->usuario?->nombre,
            creadoEn: $modelo->created_at?->format(DateTimeInterface::ATOM) ?? '',
        );
    }
}
