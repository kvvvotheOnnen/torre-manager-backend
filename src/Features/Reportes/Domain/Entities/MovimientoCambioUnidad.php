<?php

namespace Features\Reportes\Domain\Entities;

/** Un cambio de unidad, liberación o anexo dentro del historial de cambios de unidad. */
final class MovimientoCambioUnidad
{
    public const CAMBIO = 'mover';

    public const LIBERACION = 'liberar';

    public const ANEXO = 'anexar';

    public const ETIQUETAS = [
        self::CAMBIO => 'Cambio de unidad',
        self::LIBERACION => 'Liberación',
        self::ANEXO => 'Anexo',
    ];

    /**
     * @param  string[]  $agrupaciones  agrupaciones afectadas, sin repetir
     */
    public function __construct(
        private readonly string $tipo,
        private readonly string $fechaHora,
        private readonly string $residentes,
        private readonly string $unidad,
        private readonly ?string $destino,
        private readonly array $agrupaciones,
        private readonly ?string $realizadoPor,
        private readonly int $entradas,
        private readonly int $salidas,
        private readonly int $reasignaciones = 0,
        private readonly ?string $detalle = null,
    ) {}

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function etiqueta(): string
    {
        return self::ETIQUETAS[$this->tipo] ?? ucfirst($this->tipo);
    }

    /** Fecha y hora local del cambio, `AAAA-MM-DD HH:MM`. */
    public function fechaHora(): string
    {
        return $this->fechaHora;
    }

    /** Nombre del residente o de los ocupantes liberados. */
    public function residentes(): string
    {
        return $this->residentes;
    }

    /** Unidad de origen (cambio) o unidad afectada (liberación y anexo). */
    public function unidad(): string
    {
        return $this->unidad;
    }

    /** Unidad de destino; solo en los cambios de unidad. */
    public function destino(): ?string
    {
        return $this->destino;
    }

    /** @return string[] */
    public function agrupaciones(): array
    {
        return $this->agrupaciones;
    }

    public function realizadoPor(): ?string
    {
        return $this->realizadoPor;
    }

    /** Ocupantes que llegan a una unidad con este movimiento. */
    public function entradas(): int
    {
        return $this->entradas;
    }

    /** Ocupantes que dejan una unidad con este movimiento. */
    public function salidas(): int
    {
        return $this->salidas;
    }

    /** Reservas y paquetes reasignados a la unidad de destino. */
    public function reasignaciones(): int
    {
        return $this->reasignaciones;
    }

    public function detalle(): ?string
    {
        return $this->detalle;
    }
}
