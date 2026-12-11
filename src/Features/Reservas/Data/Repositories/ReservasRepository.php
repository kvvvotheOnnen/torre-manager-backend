<?php

namespace Features\Reservas\Data\Repositories;

use App\Models\BloqueoReserva as BloqueoReservaModel;
use App\Models\InstalacionExtra as InstalacionExtraModel;
use App\Models\PagoReserva as PagoReservaModel;
use App\Models\Reserva as ReservaModel;
use DateTimeZone;
use Features\Pagos\Domain\Entities\ResultadoTransaccionWebpay;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reservas\Domain\Entities\BloqueoReserva;
use Features\Reservas\Domain\Entities\EspacioReservable;
use Features\Reservas\Domain\Entities\EstadoPagoReserva;
use Features\Reservas\Domain\Entities\EstadoReserva;
use Features\Reservas\Domain\Entities\PagoReserva;
use Features\Reservas\Domain\Entities\Reserva;
use Features\Reservas\Domain\Entities\ResumenRecaudacionReservas;
use Features\Reservas\Domain\Exceptions\EspacioNoEncontradoException;
use Features\Reservas\Domain\Exceptions\PagoReservaInvalidoException;
use Features\Reservas\Domain\Exceptions\ReservaNoEncontradaException;
use Features\Reservas\Domain\Repositories\ReservasRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class ReservasRepository implements ReservasRepositoryInterface
{
    private const RELACIONES = [
        'instalacionExtra',
        'unidadPrincipal',
        'usuario',
        'decididoPor',
    ];

    private const BLOQUEO_RELACIONES = [
        'instalacionExtra',
        'creadoPor',
        'desbloqueadoPor',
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

    public function actualizarPrecioReferencia(
        string $espacioId,
        string $proyectoId,
        int $precioReferencia,
    ): EspacioReservable {
        $espacio = InstalacionExtraModel::query()
            ->whereKey($espacioId)
            ->where('proyecto_id', $proyectoId)
            ->first();

        if ($espacio === null) {
            throw EspacioNoEncontradoException::porqueNoExiste();
        }

        $espacio->update(['precio_referencia' => $precioReferencia]);

        return $this->aEspacio($espacio->refresh());
    }

    public function obtenerReservaPagable(
        string $id,
        string $proyectoId,
        string $usuarioId,
    ): Reserva {
        $reserva = $this->consultaConRelaciones()
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->where('usuario_id', $usuarioId)
            ->first();

        if ($reserva === null) {
            throw ReservaNoEncontradaException::porqueNoExiste();
        }

        $entidad = $this->aEntidad($reserva);

        if (! $entidad->puedePagar() || $entidad->pagoVencido(now()->toIso8601String())) {
            throw PagoReservaInvalidoException::porqueReservaNoPagable();
        }

        return $entidad;
    }

    public function crearPagoIniciado(
        string $reservaId,
        string $proyectoId,
        string $usuarioId,
        string $buyOrder,
        string $sessionId,
        int $monto,
    ): PagoReserva {
        $pago = PagoReservaModel::query()->create([
            'reserva_id' => $reservaId,
            'proyecto_id' => $proyectoId,
            'usuario_id' => $usuarioId,
            'buy_order' => $buyOrder,
            'session_id' => $sessionId,
            'monto' => $monto,
            'estado' => EstadoPagoReserva::Iniciado->value,
        ]);

        return $this->aPago($pago);
    }

    public function actualizarPagoToken(string $pagoId, string $token, string $urlWebpay): void
    {
        PagoReservaModel::query()
            ->whereKey($pagoId)
            ->update([
                'token_ws' => $token,
                'url_webpay' => $urlWebpay,
            ]);
    }

    public function obtenerPagoPorToken(string $token): ?PagoReserva
    {
        $pago = PagoReservaModel::query()
            ->where('token_ws', $token)
            ->first();

        return $pago !== null ? $this->aPago($pago) : null;
    }

    public function obtenerUrlWebpayPorToken(string $token): ?string
    {
        $url = PagoReservaModel::query()
            ->where('token_ws', $token)
            ->value('url_webpay');

        return $url !== null ? (string) $url : null;
    }

    public function marcarPagoAprobado(
        string $pagoId,
        ResultadoTransaccionWebpay $resultado,
    ): PagoReserva {
        DB::transaction(function () use ($pagoId, $resultado): void {
            $pago = PagoReservaModel::query()->whereKey($pagoId)->lockForUpdate()->first();

            if ($pago === null) {
                throw PagoReservaInvalidoException::porquePagoNoEncontrado();
            }

            if ($pago->estado === EstadoPagoReserva::Aprobado->value) {
                return;
            }

            $pago->fill([
                'estado' => EstadoPagoReserva::Aprobado->value,
                'response_code' => $resultado->responseCode(),
                'estado_transbank' => $resultado->estadoTransbank(),
                'authorization_code' => $resultado->authorizationCode(),
                'payment_type_code' => $resultado->paymentTypeCode(),
                'installments_number' => $resultado->installmentsNumber(),
                'card_last4' => $resultado->cardLast4(),
                'vci' => $resultado->vci(),
                'transaccion_en' => $resultado->transaccionEn(),
                'pagado_en' => now(),
                'payload' => $resultado->payload(),
            ]);
            $pago->save();

            ReservaModel::query()
                ->whereKey($pago->reserva_id)
                ->update([
                    'estado_pago' => EstadoPagoReserva::Aprobado->value,
                    'pagado_en' => now(),
                ]);
        });

        return $this->aPago(PagoReservaModel::query()->findOrFail($pagoId));
    }

    public function marcarPagoFallido(
        string $pagoId,
        EstadoPagoReserva $estado,
        ?ResultadoTransaccionWebpay $resultado = null,
    ): PagoReserva {
        $pago = PagoReservaModel::query()->findOrFail($pagoId);

        $pago->fill([
            'estado' => $estado->value,
            'response_code' => $resultado?->responseCode(),
            'estado_transbank' => $resultado?->estadoTransbank(),
            'authorization_code' => $resultado?->authorizationCode(),
            'payment_type_code' => $resultado?->paymentTypeCode(),
            'installments_number' => $resultado?->installmentsNumber(),
            'card_last4' => $resultado?->cardLast4(),
            'vci' => $resultado?->vci(),
            'transaccion_en' => $resultado?->transaccionEn(),
            'payload' => $resultado?->payload(),
        ]);
        $pago->save();

        if ($estado === EstadoPagoReserva::Rechazado) {
            ReservaModel::query()
                ->whereKey($pago->reserva_id)
                ->update(['estado_pago' => EstadoPagoReserva::Rechazado->value]);
        }

        return $this->aPago($pago);
    }

    public function expirarPagosVencidos(string $ahora): array
    {
        $reservas = $this->consultaConRelaciones()
            ->where('estado', EstadoReserva::Aprobada->value)
            ->whereIn('estado_pago', [
                EstadoPagoReserva::Pendiente->value,
                EstadoPagoReserva::Rechazado->value,
            ])
            ->whereNotNull('pago_expira_en')
            ->where('pago_expira_en', '<=', $ahora)
            ->get();

        $expiradas = [];

        foreach ($reservas as $reserva) {
            $pagoIniciadoReciente = PagoReservaModel::query()
                ->where('reserva_id', $reserva->getKey())
                ->where('estado', EstadoPagoReserva::Iniciado->value)
                ->where('created_at', '>=', now()->subMinutes(30))
                ->exists();

            if ($pagoIniciadoReciente) {
                continue;
            }

            $reserva->update([
                'estado' => EstadoReserva::Expirada->value,
                'estado_pago' => EstadoPagoReserva::Expirado->value,
            ]);

            $expiradas[] = $this->aEntidad($reserva->refresh());
        }

        return $expiradas;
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

    public function bloqueosActivosDelMes(
        string $espacioId,
        string $fechaInicio,
        string $fechaFin,
    ): array {
        return BloqueoReservaModel::query()
            ->with(self::BLOQUEO_RELACIONES)
            ->where('instalacion_extra_id', $espacioId)
            ->where('activo', true)
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->orderBy('fecha')
            ->get()
            ->map(fn (BloqueoReservaModel $model): BloqueoReserva => $this->aBloqueo($model))
            ->all();
    }

    public function existeBloqueoActivo(string $espacioId, string $fecha): bool
    {
        return BloqueoReservaModel::query()
            ->where('instalacion_extra_id', $espacioId)
            ->whereDate('fecha', $fecha)
            ->where('activo', true)
            ->exists();
    }

    public function crearBloqueo(array $datos): BloqueoReserva
    {
        $bloqueo = BloqueoReservaModel::query()->create($datos);
        $bloqueo->load(self::BLOQUEO_RELACIONES);

        return $this->aBloqueo($bloqueo);
    }

    public function obtenerBloqueoActivo(string $id, string $proyectoId): BloqueoReserva
    {
        $bloqueo = BloqueoReservaModel::query()
            ->with(self::BLOQUEO_RELACIONES)
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->where('activo', true)
            ->first();

        if ($bloqueo === null) {
            throw ReservaNoEncontradaException::porqueNoExiste();
        }

        return $this->aBloqueo($bloqueo);
    }

    public function desbloquearBloqueo(
        string $id,
        string $proyectoId,
        string $usuarioId,
    ): BloqueoReserva {
        $bloqueo = BloqueoReservaModel::query()
            ->whereKey($id)
            ->where('proyecto_id', $proyectoId)
            ->where('activo', true)
            ->first();

        if ($bloqueo === null) {
            throw ReservaNoEncontradaException::porqueNoExiste();
        }

        $bloqueo->fill([
            'activo' => false,
            'desbloqueado_por' => $usuarioId,
            'desbloqueado_en' => now(),
        ])->save();

        $bloqueo->load(self::BLOQUEO_RELACIONES);

        return $this->aBloqueo($bloqueo);
    }

    public function listarBloqueos(
        string $proyectoId,
        ?string $espacioId = null,
        ?bool $activo = null,
    ): array {
        $consulta = BloqueoReservaModel::query()
            ->with(self::BLOQUEO_RELACIONES)
            ->where('proyecto_id', $proyectoId)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($espacioId !== null) {
            $consulta->where('instalacion_extra_id', $espacioId);
        }

        if ($activo !== null) {
            $consulta->where('activo', $activo);
        }

        return $consulta
            ->get()
            ->map(fn (BloqueoReservaModel $model): BloqueoReserva => $this->aBloqueo($model))
            ->all();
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
            ->orderByDesc('created_at')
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

    public function resumenRecaudacionMesEnCurso(string $proyectoId): ResumenRecaudacionReservas
    {
        $zona = (string) config('reportes.zona', 'America/Santiago');
        $periodo = PeriodoPagos::mesCalendario(now($zona)->format('Y-m'), $zona);
        $utc = new DateTimeZone('UTC');

        $resumen = PagoReservaModel::query()
            ->where('proyecto_id', $proyectoId)
            ->where('estado', EstadoPagoReserva::Aprobado->value)
            ->where('pagado_en', '>=', $periodo->inicio()->setTimezone($utc)->format('Y-m-d H:i:s'))
            ->where('pagado_en', '<', $periodo->fin()->setTimezone($utc)->format('Y-m-d H:i:s'))
            ->selectRaw('coalesce(sum(monto), 0) as monto, count(*) as pagos')
            ->first();

        return new ResumenRecaudacionReservas(
            periodo: $periodo->clave(),
            periodoNombre: $periodo->etiqueta(),
            montoRecaudado: (int) ($resumen?->monto ?? 0),
            pagos: (int) ($resumen?->pagos ?? 0),
        );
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
            precioReferencia: (int) ($model->precio_referencia ?? 0),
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
            monto: $model->monto !== null ? (int) $model->monto : null,
            estadoPago: $model->estado_pago !== null
                ? EstadoPagoReserva::tryFrom((string) $model->estado_pago)
                : null,
            pagoExpiraEn: $model->pago_expira_en?->toIso8601String(),
            pagadoEn: $model->pagado_en?->toIso8601String(),
            precioReferencia: $model->precio_referencia !== null ? (int) $model->precio_referencia : null,
            motivoRechazo: $model->motivo_rechazo,
            decididoPorNombre: $model->decididoPor?->nombre,
            decididoEn: $model->decidido_en?->toIso8601String(),
            creadoEn: $model->created_at?->toIso8601String(),
        );
    }

    private function aBloqueo(BloqueoReservaModel $model): BloqueoReserva
    {
        return new BloqueoReserva(
            id: (string) $model->getKey(),
            proyectoId: (string) $model->proyecto_id,
            espacioId: (string) $model->instalacion_extra_id,
            espacioNombre: (string) ($model->instalacionExtra?->nombre ?? ''),
            fecha: $model->fecha->format('Y-m-d'),
            motivo: (string) $model->motivo,
            activo: (bool) $model->activo,
            creadoPorNombre: $model->creadoPor?->nombre,
            creadoEn: $model->created_at?->toIso8601String(),
            desbloqueadoPorNombre: $model->desbloqueadoPor?->nombre,
            desbloqueadoEn: $model->desbloqueado_en?->toIso8601String(),
        );
    }

    private function aPago(PagoReservaModel $model): PagoReserva
    {
        return new PagoReserva(
            id: (string) $model->getKey(),
            reservaId: (string) $model->reserva_id,
            proyectoId: (string) $model->proyecto_id,
            usuarioId: $model->usuario_id !== null ? (string) $model->usuario_id : null,
            monto: (int) $model->monto,
            estado: EstadoPagoReserva::tryFrom((string) $model->estado) ?? EstadoPagoReserva::Iniciado,
            responseCode: $model->response_code !== null ? (int) $model->response_code : null,
            estadoTransbank: $model->estado_transbank,
            authorizationCode: $model->authorization_code,
            paymentTypeCode: $model->payment_type_code,
            installmentsNumber: $model->installments_number !== null ? (int) $model->installments_number : null,
            cardLast4: $model->card_last4,
            vci: $model->vci,
            transaccionEn: $model->transaccion_en?->toIso8601String(),
            pagadoEn: $model->pagado_en?->toIso8601String(),
            creadoEn: (string) $model->created_at?->toIso8601String(),
        );
    }
}
