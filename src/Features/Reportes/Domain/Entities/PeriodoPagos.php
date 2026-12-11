<?php

namespace Features\Reportes\Domain\Entities;

use DateTimeImmutable;
use DateTimeZone;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;

/**
 * Rango de fechas de un reporte de pagos de gasto común, en hora local.
 *
 * - Mensual: el período de un mes M empieza el día de corte del mes anterior
 *   a las 00:00 y termina justo antes del día de corte de M (fin exclusivo).
 *   Con corte 27, enero 2027 = 27/12/2026 al 26/01/2027.
 * - Diario: un día calendario, de 00:00 a 00:00 del día siguiente.
 */
final class PeriodoPagos
{
    public const MENSUAL = 'mensual';

    public const DIARIO = 'diario';

    private const MESES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    private function __construct(
        private readonly string $tipo,
        private readonly string $clave,
        private readonly DateTimeImmutable $inicio,
        private readonly DateTimeImmutable $fin,
        private readonly string $etiqueta,
        private readonly ?int $diaCorte,
    ) {}

    public static function mensual(string $periodo, int $diaCorte, string $zona): self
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

        $fin = new DateTimeImmutable(
            sprintf('%04d-%02d-%02d 00:00:00', $anio, $mes, $diaCorte),
            new DateTimeZone($zona),
        );

        return new self(
            tipo: self::MENSUAL,
            clave: sprintf('%04d-%02d', $anio, $mes),
            inicio: $fin->modify('-1 month'),
            fin: $fin,
            etiqueta: self::MESES[$mes].' '.$anio,
            diaCorte: $diaCorte,
        );
    }

    /**
     * Mes calendario completo: del día 1 a las 00:00 al día 1 del mes
     * siguiente (fin exclusivo). Lo usa el historial de paquetería.
     */
    public static function mesCalendario(string $periodo, string $zona): self
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $periodo, $partes) !== 1) {
            throw PeriodoReporteInvalidoException::porFormato($periodo);
        }

        $anio = (int) $partes[1];
        $mes = (int) $partes[2];

        if ($mes < 1 || $mes > 12 || $anio < 2000) {
            throw PeriodoReporteInvalidoException::porFormato($periodo);
        }

        $inicio = new DateTimeImmutable(
            sprintf('%04d-%02d-01 00:00:00', $anio, $mes),
            new DateTimeZone($zona),
        );

        return new self(
            tipo: self::MENSUAL,
            clave: sprintf('%04d-%02d', $anio, $mes),
            inicio: $inicio,
            fin: $inicio->modify('+1 month'),
            etiqueta: self::MESES[$mes].' '.$anio,
            diaCorte: null,
        );
    }

    public static function diario(string $fecha, string $zona): self
    {
        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha, new DateTimeZone($zona));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1
            || $inicio === false
            || $inicio->format('Y-m-d') !== $fecha) {
            throw PeriodoReporteInvalidoException::porFecha($fecha);
        }

        return new self(
            tipo: self::DIARIO,
            clave: $fecha,
            inicio: $inicio,
            fin: $inicio->modify('+1 day'),
            etiqueta: $inicio->format('d/m/Y'),
            diaCorte: null,
        );
    }

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function esMensual(): bool
    {
        return $this->tipo === self::MENSUAL;
    }

    /** `AAAA-MM` en el mensual, `AAAA-MM-DD` en el diario. */
    public function clave(): string
    {
        return $this->clave;
    }

    /** Inicio del período (inclusive), en hora local. */
    public function inicio(): DateTimeImmutable
    {
        return $this->inicio;
    }

    /** Fin del período (exclusivo), en hora local. */
    public function fin(): DateTimeImmutable
    {
        return $this->fin;
    }

    /** Último día incluido en el período. */
    public function ultimoDia(): DateTimeImmutable
    {
        return $this->fin->modify('-1 day');
    }

    /** Día de corte del mensual; null en el diario. */
    public function diaCorte(): ?int
    {
        return $this->diaCorte;
    }

    public function etiqueta(): string
    {
        return $this->etiqueta;
    }

    public function rangoLegible(): string
    {
        return $this->esMensual()
            ? $this->inicio->format('d/m/Y').' al '.$this->ultimoDia()->format('d/m/Y')
            : $this->inicio->format('d/m/Y');
    }
}
