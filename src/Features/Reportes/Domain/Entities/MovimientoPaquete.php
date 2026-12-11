<?php

namespace Features\Reportes\Domain\Entities;

/** Un ingreso o retiro de paquete dentro del historial de paquetería. */
final class MovimientoPaquete
{
    public const INGRESO = 'ingreso';

    public const RETIRO = 'retiro';

    public function __construct(
        private readonly string $tipo,
        private readonly string $fechaHora,
        private readonly string $unidad,
        private readonly string $descripcion,
        private readonly ?string $remitente,
        private readonly ?string $residente,
        private readonly ?string $responsable,
    ) {}

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function esIngreso(): bool
    {
        return $this->tipo === self::INGRESO;
    }

    /** Fecha y hora local con formato `AAAA-MM-DD HH:MM`. */
    public function fechaHora(): string
    {
        return $this->fechaHora;
    }

    public function unidad(): string
    {
        return $this->unidad;
    }

    public function descripcion(): string
    {
        return $this->descripcion;
    }

    public function remitente(): ?string
    {
        return $this->remitente;
    }

    public function residente(): ?string
    {
        return $this->residente;
    }

    /** Quién registró el ingreso o el nombre de quien retiró el paquete. */
    public function responsable(): ?string
    {
        return $this->responsable;
    }
}
