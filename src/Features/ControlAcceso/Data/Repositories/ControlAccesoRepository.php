<?php

namespace Features\ControlAcceso\Data\Repositories;

use App\Models\ConfiguracionControlAcceso as ConfiguracionModel;
use App\Models\RegistroAcceso as RegistroAccesoModel;
use App\Models\RegistroVehiculo as RegistroVehiculoModel;
use App\Models\UnidadAccesoria as UnidadAccesoriaModel;
use App\Models\Visita as VisitaModel;
use Features\ControlAcceso\Domain\Entities\ConfiguracionControlAcceso;
use Features\ControlAcceso\Domain\Entities\Estacionamiento;
use Features\ControlAcceso\Domain\Entities\EstadoVisita;
use Features\ControlAcceso\Domain\Entities\OrigenVisita;
use Features\ControlAcceso\Domain\Entities\RegistroAcceso;
use Features\ControlAcceso\Domain\Entities\RegistroVehiculo;
use Features\ControlAcceso\Domain\Entities\TipoMovimiento;
use Features\ControlAcceso\Domain\Entities\TipoPersona;
use Features\ControlAcceso\Domain\Entities\TipoVehiculo;
use Features\ControlAcceso\Domain\Entities\Visita;
use Features\ControlAcceso\Domain\Exceptions\VisitaNoEncontradaException;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;
use Features\Infraestructura\Domain\Entities\TipoAsignacion;
use Features\Infraestructura\Domain\Entities\TipoUnidadAccesoria;
use Illuminate\Database\Eloquent\Builder;

final class ControlAccesoRepository implements ControlAccesoRepositoryInterface
{
    private const VISITA_RELACIONES = ['unidadPrincipal', 'usuario'];

    private const ACCESO_RELACIONES = [
        'unidadPrincipal',
        'registradoPor',
        'salida',
        'vehiculo.estacionamiento',
    ];

    private const VEHICULO_RELACIONES = [
        'unidadPrincipal',
        'estacionamiento',
        'registradoPor',
    ];

    public function listarVisitasDeUsuario(string $usuarioId, string $proyectoId): array
    {
        return VisitaModel::query()
            ->with(self::VISITA_RELACIONES)
            ->where('usuario_id', $usuarioId)
            ->where('proyecto_id', $proyectoId)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VisitaModel $model): Visita => $this->aVisita($model))
            ->all();
    }

    public function listarVisitasPorFecha(string $proyectoId, string $fecha): array
    {
        return VisitaModel::query()
            ->with(self::VISITA_RELACIONES)
            ->where('proyecto_id', $proyectoId)
            ->whereDate('fecha', $fecha)
            ->orderBy('hora_desde')
            ->orderBy('id')
            ->get()
            ->map(fn (VisitaModel $model): Visita => $this->aVisita($model))
            ->all();
    }

    public function contarVisitasEsperadasParaFecha(string $proyectoId, string $fecha): int
    {
        return VisitaModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereDate('fecha', $fecha)
            ->whereIn('estado', [
                EstadoVisita::Autorizada->value,
                EstadoVisita::EnCurso->value,
            ])
            ->count();
    }

    public function contarAccesosAbiertos(string $proyectoId): int
    {
        return RegistroAccesoModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('tipo_movimiento', TipoMovimiento::Entrada->value)
            ->whereDoesntHave('salida')
            ->count();
    }

    public function listarVisitasPasadas(string $proyectoId, string $fechaHoy): array
    {
        return VisitaModel::query()
            ->with(self::VISITA_RELACIONES)
            ->where('proyecto_id', $proyectoId)
            ->where(function (Builder $query) use ($fechaHoy): void {
                $query->whereIn('estado', [
                    EstadoVisita::Finalizada->value,
                    EstadoVisita::Cancelada->value,
                    EstadoVisita::Vencida->value,
                ])->orWhere(function (Builder $sub) use ($fechaHoy): void {
                    $sub->where('estado', EstadoVisita::Autorizada->value)
                        ->whereDate('fecha', '<=', $fechaHoy);
                });
            })
            ->orderByDesc('fecha')
            ->orderByDesc('hora_desde')
            ->orderByDesc('id')
            ->limit(500)
            ->get()
            ->map(fn (VisitaModel $model): Visita => $this->aVisita($model))
            ->all();
    }

    public function obtenerVisita(string $id, string $proyectoId): ?Visita
    {
        $visita = VisitaModel::query()
            ->with(self::VISITA_RELACIONES)
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->first();

        return $visita !== null ? $this->aVisita($visita) : null;
    }

    public function crearVisita(array $datos): Visita
    {
        $visita = VisitaModel::query()->create($datos);
        $visita->load(self::VISITA_RELACIONES);

        return $this->aVisita($visita);
    }

    public function actualizarVisita(string $id, string $proyectoId, array $datos): Visita
    {
        $visita = VisitaModel::query()
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->first();

        if ($visita === null) {
            throw VisitaNoEncontradaException::porqueNoExiste();
        }

        $visita->fill($datos)->save();
        $visita->load(self::VISITA_RELACIONES);

        return $this->aVisita($visita);
    }

    public function crearAcceso(array $datos): RegistroAcceso
    {
        $acceso = RegistroAccesoModel::query()->create($datos);
        $acceso->load(self::ACCESO_RELACIONES);

        return $this->aAcceso($acceso);
    }

    public function obtenerAcceso(string $id, string $proyectoId): ?RegistroAcceso
    {
        $acceso = RegistroAccesoModel::query()
            ->with(self::ACCESO_RELACIONES)
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->first();

        return $acceso !== null ? $this->aAcceso($acceso) : null;
    }

    public function obtenerEntradaAbiertaDeVisita(string $visitaId): ?RegistroAcceso
    {
        $acceso = RegistroAccesoModel::query()
            ->with(self::ACCESO_RELACIONES)
            ->where('visita_id', $visitaId)
            ->where('tipo_movimiento', TipoMovimiento::Entrada->value)
            ->whereDoesntHave('salida')
            ->latest('ocurrido_at')
            ->first();

        return $acceso !== null ? $this->aAcceso($acceso) : null;
    }

    public function listarBitacora(string $proyectoId, array $filtros): array
    {
        $consulta = RegistroAccesoModel::query()
            ->with(self::ACCESO_RELACIONES)
            ->where('proyecto_id', $proyectoId);

        $tipoMovimiento = $filtros['tipo_movimiento'] ?? TipoMovimiento::Entrada->value;

        if ($tipoMovimiento !== null && $tipoMovimiento !== '') {
            $consulta->where('tipo_movimiento', $tipoMovimiento);
        }

        if (! empty($filtros['fecha'])) {
            $consulta->whereDate('ocurrido_at', $filtros['fecha']);
        }

        if (! empty($filtros['tipo_persona'])) {
            $consulta->where('tipo_persona', $filtros['tipo_persona']);
        }

        if (! empty($filtros['unidad_principal_id'])) {
            $consulta->where('unidad_principal_id', $filtros['unidad_principal_id']);
        }

        if (! empty($filtros['patente'])) {
            $patente = strtoupper(trim((string) $filtros['patente']));
            $consulta->whereHas(
                'vehiculo',
                fn (Builder $query): Builder => $query->where('patente', 'like', "%{$patente}%"),
            );
        }

        if (($filtros['solo_abiertos'] ?? false) === true) {
            $consulta->where('tipo_movimiento', TipoMovimiento::Entrada->value)
                ->whereDoesntHave('salida');
        }

        return $consulta
            ->orderByDesc('ocurrido_at')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(fn (RegistroAccesoModel $model): RegistroAcceso => $this->aAcceso($model))
            ->all();
    }

    public function crearVehiculo(array $datos): RegistroVehiculo
    {
        $vehiculo = RegistroVehiculoModel::query()->create($datos);
        $vehiculo->load(self::VEHICULO_RELACIONES);

        return $this->aVehiculo($vehiculo);
    }

    public function obtenerVehiculo(string $id, string $proyectoId): ?RegistroVehiculo
    {
        $vehiculo = RegistroVehiculoModel::query()
            ->with(self::VEHICULO_RELACIONES)
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->first();

        return $vehiculo !== null ? $this->aVehiculo($vehiculo) : null;
    }

    public function cerrarVehiculo(string $id, string $salidaEn): void
    {
        RegistroVehiculoModel::query()
            ->whereKey($id)
            ->whereNull('salida_en')
            ->update([
                'salida_en' => $salidaEn,
                'updated_at' => now(),
            ]);
    }

    public function listarEstacionamientos(string $proyectoId): array
    {
        $estacionamientos = UnidadAccesoriaModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('tipo', TipoUnidadAccesoria::Estacionamiento->value)
            ->orderBy('identificador')
            ->get();

        $abiertos = $this->vehiculosAbiertosPorEstacionamiento(
            $estacionamientos->pluck('id')->map(fn ($id): string => (string) $id)->all(),
        );

        return $estacionamientos
            ->map(fn (UnidadAccesoriaModel $model): Estacionamiento => $this->aEstacionamiento(
                $model,
                $abiertos[(string) $model->getKey()] ?? null,
            ))
            ->all();
    }

    public function listarEstacionamientosDeUnidad(string $proyectoId, string $unidadPrincipalId): array
    {
        $estacionamientos = UnidadAccesoriaModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('unidad_principal_id', $unidadPrincipalId)
            ->where('tipo', TipoUnidadAccesoria::Estacionamiento->value)
            ->where('asignacion', TipoAsignacion::Departamento->value)
            ->orderBy('identificador')
            ->get();

        $abiertos = $this->vehiculosAbiertosPorEstacionamiento(
            $estacionamientos->pluck('id')->map(fn ($id): string => (string) $id)->all(),
        );

        return $estacionamientos
            ->map(fn (UnidadAccesoriaModel $model): Estacionamiento => $this->aEstacionamiento(
                $model,
                $abiertos[(string) $model->getKey()] ?? null,
            ))
            ->all();
    }

    public function estacionamientosPorUnidades(string $proyectoId, array $unidadIds): array
    {
        if ($unidadIds === []) {
            return [];
        }

        $estacionamientos = UnidadAccesoriaModel::query()
            ->where('proyecto_id', $proyectoId)
            ->whereIn('unidad_principal_id', $unidadIds)
            ->where('tipo', TipoUnidadAccesoria::Estacionamiento->value)
            ->where('asignacion', TipoAsignacion::Departamento->value)
            ->orderBy('identificador')
            ->get();

        $abiertos = $this->vehiculosAbiertosPorEstacionamiento(
            $estacionamientos->pluck('id')->map(fn ($id): string => (string) $id)->all(),
        );

        $resultado = [];
        foreach ($unidadIds as $unidadId) {
            $resultado[(string) $unidadId] = [];
        }

        foreach ($estacionamientos as $estacionamiento) {
            $unidadId = (string) $estacionamiento->unidad_principal_id;
            $resultado[$unidadId][] = $this->aEstacionamiento(
                $estacionamiento,
                $abiertos[(string) $estacionamiento->getKey()] ?? null,
            );
        }

        return $resultado;
    }

    public function obtenerConfiguracion(string $proyectoId): ConfiguracionControlAcceso
    {
        $configuracion = ConfiguracionModel::query()
            ->where('proyecto_id', $proyectoId)
            ->first();

        $horaLimite = $configuracion?->hora_limite_estacionamiento_visita
            ?? (string) config('control_acceso.hora_limite_estacionamiento_visita', '22:00');

        return new ConfiguracionControlAcceso(
            proyectoId: $proyectoId,
            horaLimiteEstacionamientoVisita: substr((string) $horaLimite, 0, 5),
            minutosTolerancia: (int) ($configuracion?->minutos_tolerancia
                ?? config('control_acceso.minutos_tolerancia', 15)),
            zonaHoraria: (string) config('control_acceso.zona_horaria', 'America/Santiago'),
        );
    }

    public function guardarConfiguracion(string $proyectoId, string $horaLimite, int $minutosTolerancia): ConfiguracionControlAcceso
    {
        ConfiguracionModel::query()->updateOrCreate(
            ['proyecto_id' => $proyectoId],
            [
                'hora_limite_estacionamiento_visita' => $horaLimite,
                'minutos_tolerancia' => $minutosTolerancia,
            ],
        );

        return $this->obtenerConfiguracion($proyectoId);
    }

    /**
     * @param  string[]  $estacionamientoIds
     * @return array<string, RegistroVehiculoModel>
     */
    private function vehiculosAbiertosPorEstacionamiento(array $estacionamientoIds): array
    {
        if ($estacionamientoIds === []) {
            return [];
        }

        return RegistroVehiculoModel::query()
            ->with(self::VEHICULO_RELACIONES)
            ->whereIn('estacionamiento_id', $estacionamientoIds)
            ->whereNull('salida_en')
            ->get()
            ->keyBy(fn (RegistroVehiculoModel $model): string => (string) $model->estacionamiento_id)
            ->all();
    }

    private function aVisita(VisitaModel $model): Visita
    {
        return new Visita(
            id: (string) $model->getKey(),
            proyectoId: (string) $model->proyecto_id,
            unidadPrincipalId: (string) $model->unidad_principal_id,
            unidadIdentificador: (string) ($model->unidadPrincipal?->identificador ?? ''),
            usuarioId: $model->usuario_id !== null ? (string) $model->usuario_id : null,
            usuarioNombre: $model->usuario?->nombre,
            creadoPor: (string) $model->creado_por,
            origen: OrigenVisita::tryFrom((string) $model->origen) ?? OrigenVisita::Residente,
            nombreVisitante: (string) $model->nombre_visitante,
            documento: $model->documento,
            telefono: $model->telefono,
            cantidadPersonas: (int) $model->cantidad_personas,
            fecha: $model->fecha->format('Y-m-d'),
            horaDesde: substr((string) $model->hora_desde, 0, 5),
            horaHasta: substr((string) $model->hora_hasta, 0, 5),
            requiereEstacionamiento: (bool) $model->requiere_estacionamiento,
            patente: $model->patente,
            notas: $model->notas,
            estado: EstadoVisita::tryFrom((string) $model->estado) ?? EstadoVisita::Autorizada,
            creadoEn: $model->created_at?->toIso8601String(),
        );
    }

    private function aAcceso(RegistroAccesoModel $model): RegistroAcceso
    {
        $salida = $model->relationLoaded('salida') ? $model->salida : null;
        $vehiculo = $model->relationLoaded('vehiculo') ? $model->vehiculo : null;

        return new RegistroAcceso(
            id: (string) $model->getKey(),
            proyectoId: (string) $model->proyecto_id,
            visitaId: $model->visita_id !== null ? (string) $model->visita_id : null,
            unidadPrincipalId: $model->unidad_principal_id !== null ? (string) $model->unidad_principal_id : null,
            unidadIdentificador: $model->unidadPrincipal?->identificador,
            usuarioResidenteId: $model->usuario_residente_id !== null ? (string) $model->usuario_residente_id : null,
            tipoPersona: TipoPersona::tryFrom((string) $model->tipo_persona) ?? TipoPersona::Otro,
            nombre: (string) $model->nombre,
            documento: $model->documento,
            tipoMovimiento: TipoMovimiento::tryFrom((string) $model->tipo_movimiento) ?? TipoMovimiento::Entrada,
            registroEntradaId: $model->registro_entrada_id !== null ? (string) $model->registro_entrada_id : null,
            ocurridoAt: $model->ocurrido_at->toIso8601String(),
            registradoPorNombre: $model->registradoPor?->nombre,
            observaciones: $model->observaciones,
            salidaEn: $salida?->ocurrido_at?->toIso8601String(),
            vehiculo: $vehiculo !== null ? $this->aVehiculo($vehiculo) : null,
            creadoEn: $model->created_at?->toIso8601String(),
        );
    }

    private function aVehiculo(RegistroVehiculoModel $model): RegistroVehiculo
    {
        $vencido = $model->salida_en === null
            && $model->vigencia_hasta !== null
            && $model->vigencia_hasta->isPast();

        return new RegistroVehiculo(
            id: (string) $model->getKey(),
            proyectoId: (string) $model->proyecto_id,
            unidadPrincipalId: $model->unidad_principal_id !== null ? (string) $model->unidad_principal_id : null,
            unidadIdentificador: $model->unidadPrincipal?->identificador,
            visitaId: $model->visita_id !== null ? (string) $model->visita_id : null,
            registroAccesoId: $model->registro_acceso_id !== null ? (string) $model->registro_acceso_id : null,
            estacionamientoId: $model->estacionamiento_id !== null ? (string) $model->estacionamiento_id : null,
            estacionamientoIdentificador: $model->estacionamiento?->identificador,
            patente: (string) $model->patente,
            tipoVehiculo: TipoVehiculo::tryFrom((string) $model->tipo_vehiculo) ?? TipoVehiculo::Otro,
            entradaEn: $model->entrada_en->toIso8601String(),
            salidaEn: $model->salida_en?->toIso8601String(),
            vigenciaHasta: $model->vigencia_hasta?->toIso8601String(),
            vencido: $vencido,
            registradoPorNombre: $model->registradoPor?->nombre,
            observaciones: $model->observaciones,
            creadoEn: $model->created_at?->toIso8601String(),
        );
    }

    private function aEstacionamiento(
        UnidadAccesoriaModel $model,
        ?RegistroVehiculoModel $abierto,
    ): Estacionamiento {
        $vencido = $abierto !== null
            && $abierto->vigencia_hasta !== null
            && $abierto->vigencia_hasta->isPast();

        return new Estacionamiento(
            id: (string) $model->getKey(),
            proyectoId: (string) $model->proyecto_id,
            unidadPrincipalId: $model->unidad_principal_id !== null ? (string) $model->unidad_principal_id : null,
            identificador: (string) $model->identificador,
            asignacion: $model->asignacion,
            ocupado: $abierto !== null,
            patente: $abierto?->patente,
            entradaEn: $abierto?->entrada_en?->toIso8601String(),
            vigenciaHasta: $abierto?->vigencia_hasta?->toIso8601String(),
            vencido: $vencido,
        );
    }
}
