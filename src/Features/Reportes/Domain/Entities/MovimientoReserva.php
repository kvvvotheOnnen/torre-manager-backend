<?php

namespace Features\Reportes\Domain\Entities;

/** Un evento con fecha de las reservas de espacios comunes (quincho y otros). */
final class MovimientoReserva
{
    public const SOLICITUD = 'solicitud';

    public const APROBACION = 'aprobacion';

    public const RECHAZO = 'rechazo';

    public const PAGO = 'pago';

    public const BLOQUEO = 'bloqueo';

    public const DESBLOQUEO = 'desbloqueo';

    public const ETIQUETAS = [
        self::SOLICITUD => 'Solicitud',
        self::APROBACION => 'Aprobación',
        self::RECHAZO => 'Rechazo',
        self::PAGO => 'Pago',
        self::BLOQUEO => 'Bloqueo',
        self::DESBLOQUEO => 'Desbloqueo',
    ];

    public function __construct(
        private readonly string $tipo,
        private readonly string $fechaHora,
        private readonly string $espacio,
        private readonly string $fechaReservada,
        private readonly ?string $unidad,
        private readonly ?string $responsable,
        private readonly ?string $detalle = null,
        private readonly int $monto = 0,
    ) {}

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function etiqueta(): string
    {
        return self::ETIQUETAS[$this->tipo] ?? $this->tipo;
    }

    /** Fecha y hora local del evento, `AAAA-MM-DD HH:MM`. */
    public function fechaHora(): string
    {
        return $this->fechaHora;
    }

    public function espacio(): string
    {
        return $this->espacio;
    }

    /** Día reservado o bloqueado, `AAAA-MM-DD`. */
    public function fechaReservada(): string
    {
        return $this->fechaReservada;
    }

    public function unidad(): ?string
    {
        return $this->unidad;
    }

    /** Quién solicitó, decidió, pagó, bloqueó o desbloqueó. */
    public function responsable(): ?string
    {
        return $this->responsable;
    }

    /** Motivo del rechazo o del bloqueo. */
    public function detalle(): ?string
    {
        return $this->detalle;
    }

    /** Monto pagado (solo en pagos). */
    public function monto(): int
    {
        return $this->monto;
    }
}
