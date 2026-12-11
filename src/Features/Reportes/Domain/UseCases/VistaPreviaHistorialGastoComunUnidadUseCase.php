<?php

namespace Features\Reportes\Domain\UseCases;

use DateTimeImmutable;
use Features\Reportes\Domain\Contracts\ConsultaHistorialGastoComunUnidadInterface;
use Features\Reportes\Domain\Contracts\GeneradorPdfHistorialGastoComunUnidadInterface;
use Features\Reportes\Domain\Exceptions\RangoHistorialInvalidoException;
use Features\Reportes\Domain\Exceptions\UnidadReporteNoEncontradaException;

/**
 * Genera en el momento el PDF del historial de gasto común de una unidad.
 * Es una vista previa: no se guarda en el almacenamiento de reportes.
 */
final class VistaPreviaHistorialGastoComunUnidadUseCase
{
    public const MAXIMO_MESES = 36;

    public const MESES_POR_DEFECTO = 12;

    public function __construct(
        private readonly ConsultaHistorialGastoComunUnidadInterface $consulta,
        private readonly GeneradorPdfHistorialGastoComunUnidadInterface $generador,
    ) {}

    /**
     * @param  DateTimeImmutable  $hoy  fecha actual en la zona del proyecto
     * @return array{pdf: string, desde: string, hasta: string}
     */
    public function execute(
        string $proyectoId,
        string $unidadId,
        ?string $desde,
        ?string $hasta,
        DateTimeImmutable $hoy,
    ): array {
        $mesActual = self::indice($hoy->format('Y-m'));
        $fin = $hasta === null ? $mesActual : self::indice($hasta);
        $inicio = $desde === null ? $fin - (self::MESES_POR_DEFECTO - 1) : self::indice($desde);

        if ($inicio > $fin) {
            throw RangoHistorialInvalidoException::porOrden();
        }

        if ($fin > $mesActual) {
            throw RangoHistorialInvalidoException::porFuturo(self::mes($fin));
        }

        if ($inicio < $mesActual - (self::MAXIMO_MESES - 1)) {
            throw RangoHistorialInvalidoException::porTope(self::MAXIMO_MESES);
        }

        $reporte = $this->consulta->obtener($proyectoId, $unidadId, self::mes($inicio), self::mes($fin))
            ?? throw UnidadReporteNoEncontradaException::enProyecto();

        return [
            'pdf' => $this->generador->generar($reporte),
            'desde' => $reporte->desde(),
            'hasta' => $reporte->hasta(),
        ];
    }

    /** Meses transcurridos desde el año 0, para comparar y restar meses. */
    private static function indice(string $mes): int
    {
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $mes, $partes) !== 1) {
            throw RangoHistorialInvalidoException::porFormato($mes);
        }

        return (int) $partes[1] * 12 + (int) $partes[2] - 1;
    }

    private static function mes(int $indice): string
    {
        return sprintf('%04d-%02d', intdiv($indice, 12), $indice % 12 + 1);
    }
}
