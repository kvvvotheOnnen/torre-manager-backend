<?php

namespace Features\Reservas\Data\Repositories;

use App\Models\InstalacionExtra as InstalacionExtraModel;
use App\Models\Reserva as ReservaModel;
use Features\Reservas\Domain\Entities\EspacioReservable;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Exceptions\EspacioNoEncontradoException;
use Features\Reservas\Domain\Exceptions\ReservaNoEncontradaException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;

final class ReservasRepository implements ReservasRepositoryInterface
{
    private const RELACIONES = [
        'instalacionExtra',
        'unidadPrincipal',
        'usuario',
        'decididoPor',
    ];

    public function listarEspacios(string $proyectoId): array
    {
        return InstalacionExtraModel::query()
            ->where('proyecto_id', $proyectoId)
            ->orderBy('nombre')
            ->get()
            ->map(fn (InstalacionExtraModel $model): EspacioReservable => $this->aEspacio($model))
            ->all();
    }

    public function obtenerEspacio(string $id, string $proyectoId): EspacioReservable
    {
        $espacio = InstalacionExtraModel::query()
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->first();

        if ($espacio === null) {
            throw EspacioNoEncontradoException::porqueNoExiste();
        }

        return $this->aEspacio($espacio);
    }

    public function reservasActivasDelMes(string $espacioId, string $fechaInicio, string $fechaFin): array
    {
        return $this->consultaConRelaciones()
            ->where('instalacion_extra_id', $espacioId)
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->whereIn('estado', $this->estadosActivos())
            ->orderBy('fecha')
            ->get()
            ->map(fn (ReservaModel $model): Reserva => $this->aEntidad($model))
            ->all();
    }

    public function existeReservaActiva(string $espacioId, string $fecha): bool
    {
        return ReservaModel::query()
            ->where('instalacion_extra_id', $espacioId)
            ->whereDate('fecha', $fecha)
            ->whereIn('estado', $this->estadosActivos())
            ->exists();
    }

    public function listar(
        string $proyectoId,
        ?string $fecha = null,
        ?EstadoReserva $estado = null,
        ?string $espacioId = null,
    ): array {
        $consulta = $this->consultaConRelaciones()->where('proyecto_id', $proyectoId);

        if ($fecha !== null) {
            $consulta->whereDate('fecha', $fecha);
        }

        if ($estado !== null) {
            $consulta->where('estado', $estado->value);
        }

        if ($espacioId !== null) {
            $consulta->where('instalacion_extra_id', $espacioId);
        }

        return $consulta
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ReservaModel $model): Reserva => $this->aEntidad($model))
            ->all();
    }

    public function listarDeUsuario(string $usuarioId, string $proyectoId): array
    {
        return $this->consultaConRelaciones()
            ->where('usuario_id', $usuarioId)
            ->where('proyecto_id', $proyectoId)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ReservaModel $model): Reserva => $this->aEntidad($model))
            ->all();
    }

    public function contarPendientes(string $proyectoId): int
    {
        return ReservaModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('estado', EstadoReserva::Pendiente->value)
            ->count();
    }

    public function obtener(string $id, string $proyectoId): Reserva
    {
        $reserva = $this->consultaConRelaciones()
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->first();

        if ($reserva === null) {
            throw ReservaNoEncontradaException::porqueNoExiste();
        }

        return $this->aEntidad($reserva);
    }

    public function reasignarUnidadDeReservasFuturas(
        string $proyectoId,
        string $usuarioId,
        string $unidadOrigenId,
        string $unidadDestinoId,
        string $fechaCorte,
    ): array {
        $ids = ReservaModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('usuario_id', $usuarioId)
            ->where('unidad_principal_id', $unidadOrigenId)
            ->whereDate('fecha', '>', $fechaCorte)
            ->whereIn('estado', $this->estadosActivos())
            ->pluck('id')
            ->map(static fn ($id): string => (string) $id)
            ->all();

        if ($ids === []) {
            return [];
        }

        ReservaModel::query()
            ->whereIn('id', $ids)
            ->update([
                'unidad_principal_id' => $unidadDestinoId,
                'updated_at' => now(),
            ]);

        return $ids;
    }

    public function crear(array $datos): Reserva
    {
        $reserva = ReservaModel::query()->create($datos);
        $reserva->load(self::RELACIONES);

        return $this->aEntidad($reserva);
    }

    public function actualizar(string $id, string $proyectoId, array $datos): Reserva
    {
        $reserva = ReservaModel::query()
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->first();

        if ($reserva === null) {
            throw ReservaNoEncontradaException::porqueNoExiste();
        }

        $reserva->fill($datos)->save();
        $reserva->load(self::RELACIONES);

        return $this->aEntidad($reserva);
    }

    private function consultaConRelaciones()
    {
        return ReservaModel::query()->with(self::RELACIONES);
    }

    /** @return string[] */
    private function estadosActivos(): array
    {
        return [EstadoReserva::Pendiente->value, EstadoReserva::Aprobada->value];
    }

    private function aEspacio(InstalacionExtraModel $model): EspacioReservable
    {
        return new EspacioReservable(
            id: (string) $model->getKey(),
            proyectoId: (string) $model->proyecto_id,
            nombre: (string) $model->nombre,
            descripcion: $model->descripcion,
            capacidad: (int) $model->capacidad,
            reservable: (bool) $model->reservable,
            requiereAprobacion: (bool) $model->requiere_aprobacion,
            diasAnticipacion: (int) $model->dias_anticipacion,
            imagen: $model->imagen,
            atributos: $model->atributos ?? [],
        );
    }

    private function aEntidad(ReservaModel $model): Reserva
    {
        return new Reserva(
            id: (string) $model->getKey(),
            proyectoId: (string) $model->proyecto_id,
            espacioId: (string) $model->instalacion_extra_id,
            espacioNombre: (string) ($model->instalacionExtra?->nombre ?? ''),
            unidadPrincipalId: (string) $model->unidad_principal_id,
            unidadIdentificador: (string) ($model->unidadPrincipal?->identificador ?? ''),
            usuarioId: (string) $model->usuario_id,
            solicitanteNombre: (string) ($model->usuario?->nombre ?? ''),
            fecha: $model->fecha->format('Y-m-d'),
            cantidadPersonas: (int) $model->cantidad_personas,
            motivo: (string) $model->motivo,
            nombreResponsable: (string) $model->nombre_responsable,
            aceptaTerminos: (bool) $model->acepta_terminos,
            terminosVersion: (string) $model->terminos_version,
            estado: EstadoReserva::tryFrom((string) $model->estado) ?? EstadoReserva::Pendiente,
            motivoRechazo: $model->motivo_rechazo,
            decididoPorNombre: $model->decididoPor?->nombre,
            decididoEn: $model->decidido_en?->toIso8601String(),
            creadoEn: $model->created_at?->toIso8601String(),
        );
    }
}
