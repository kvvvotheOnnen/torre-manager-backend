<?php

namespace Features\Reportes\Domain\Entities;

use DateTimeImmutable;
use DateTimeZone;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;

/**
 * Período mensual de gasto común definido por un día de corte.
 *
 * El período de un mes M empieza el día de corte del mes anterior a las
 * 00:00 y termina justo antes del día de corte de M (fin exclusivo), en la
 * zona horaria del recinto. Con corte 27, enero 2027 = 27/12/2026 00:00 a
 * 27/01/2027 00:00 (es decir, del 27/12 al 26/01).
 */
final class PeriodoPagos
{
    private const MESES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    private function __construct(
        private readonly int $anio,
        private readonly int $mes,
        private readonly int $diaCorte,
        private readonly DateTimeZone $zona,
    ) {}

    public static function desde(string $periodo, int $diaCorte, string $zona): self
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $periodo, $partes) !== 1) {
            throw PeriodoReporteInvalidoException::porFormato($periodo);
        }

        $anio = (int) $partes[1];
        $mes = (int) $partes[2];

        if ($mes < 1 || $mes > 12 || $anio < 2000) {
            throw PeriodoReporteInvalidoException::porFormato($periodo);
        }

        if ($diaCorte < 1 || $diaCorte > 28) {
            throw PeriodoReporteInvalidoException::porDiaCorte($diaCorte);
        }

        return new self($anio, $mes, $diaCorte, new DateTimeZone($zona));
    }

    public function clave(): string
    {
        return sprintf('%04d-%02d', $this->anio, $this->mes);
    }

    /** Inicio del período (inclusive), en hora local. */
    public function inicio(): DateTimeImmutable
    {
        return $this->fin()->modify('-1 month');
    }

    /** Fin del período (exclusivo), en hora local. */
    public function fin(): DateTimeImmutable
    {
        return new DateTimeImmutable(
            sprintf('%04d-%02d-%02d 00:00:00', $this->anio, $this->mes, $this->diaCorte),
            $this->zona,
        );
    }

    /** Último día incluido en el período. */
    public function ultimoDia(): DateTimeImmutable
    {
        return $this->fin()->modify('-1 day');
    }

    public function diaCorte(): int
    {
        return $this->diaCorte;
    }

    public function etiqueta(): string
    {
        return self::MESES[$this->mes].' '.$this->anio;
    }

    public function rangoLegible(): string
    {
        return $this->inicio()->format('d/m/Y').' al '.$this->ultimoDia()->format('d/m/Y');
    }
}
