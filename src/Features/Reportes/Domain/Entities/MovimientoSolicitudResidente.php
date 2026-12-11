<?php

namespace Features\Reportes\Domain\Entities;

/** Una recepción, aprobación o rechazo dentro del historial de solicitudes de residente. */
final class MovimientoSolicitudResidente
{
    public const RECEPCION = 'recepcion';

    public const APROBACION = 'aprobacion';

    public const RECHAZO = 'rechazo';

    public const ETIQUETAS = [
        self::RECEPCION => 'Solicitud recibida',
        self::APROBACION => 'Aprobación',
        self::RECHAZO => 'Rechazo',
    ];

    public const VINCULOS = [
        'propietario' => 'Propietario',
        'arrendatario' => 'Arrendatario',
        'residente' => 'Residente',
    ];

    public const ORIGENES = [
        'autoregistro' => 'Autorregistro',
        'propietario' => 'Propietario',
        'conserje' => 'Conserje',
        'administrador' => 'Administrador',
        'importacion' => 'Importación',
        'seeder' => 'Carga inicial',
    ];

    public function __construct(
        private readonly string $tipo,
        private readonly string $fechaHora,
        private readonly string $solicitante,
        private readonly int $personas,
        private readonly int $mascotas,
        private readonly string $vinculo,
        private readonly string $origen,
        private readonly string $unidad,
        private readonly ?string $decididoPor = null,
        private readonly ?string $detalle = null,
        private readonly ?float $horasRespuesta = null,
    ) {}

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function etiqueta(): string
    {
        return self::ETIQUETAS[$this->tipo] ?? ucfirst($this->tipo);
    }

    public function esDecision(): bool
    {
        return $this->tipo !== self::RECEPCION;
    }

    /** Fecha y hora local del movimiento, `AAAA-MM-DD HH:MM`. */
    public function fechaHora(): string
    {
        return $this->fechaHora;
    }

    /** Nombre de la persona principal de la solicitud. */
    public function solicitante(): string
    {
        return $this->solicitante;
    }

    public function personas(): int
    {
        return $this->personas;
    }

    public function mascotas(): int
    {
        return $this->mascotas;
    }

    /** Código del vínculo pedido: propietario, arrendatario o residente. */
    public function vinculo(): string
    {
        return $this->vinculo;
    }

    public function vinculoLegible(): string
    {
        return self::VINCULOS[$this->vinculo] ?? ucfirst($this->vinculo);
    }

    /** Código de quién originó la solicitud. */
    public function origen(): string
    {
        return $this->origen;
    }

    public function origenLegible(): string
    {
        return self::ORIGENES[$this->origen] ?? ucfirst($this->origen);
    }

    public function unidad(): string
    {
        return $this->unidad;
    }

    public function decididoPor(): ?string
    {
        return $this->decididoPor;
    }

    /** Motivo del rechazo, si lo hubo. */
    public function detalle(): ?string
    {
        return $this->detalle;
    }

    /** Horas entre la recepción y la decisión; solo en decisiones. */
    public function horasRespuesta(): ?float
    {
        return $this->horasRespuesta;
    }
}
