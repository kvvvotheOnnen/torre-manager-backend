<?php

namespace Features\Reportes\Domain\Entities;

/** Un PDF de pagos de gasto común ya guardado en el almacenamiento. */
final class ReportePagosGuardado
{
    public function __construct(
        private readonly string $tipo,
        private readonly string $clave,
        private readonly ?int $tamano,
        private readonly ?string $generadoEn,
    ) {}

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function clave(): string
    {
        return $this->clave;
    }

    public function tamano(): ?int
    {
        return $this->tamano;
    }

    public function generadoEn(): ?string
    {
        return $this->generadoEn;
    }

    /**
     * Ruta del PDF: `{prefijo}/{proyecto}/gastos-comunes/{tipo}/{clave}.pdf`.
     * El reconciliador del reporte diario solo mira `{prefijo}/{proyecto}/*.pdf`.
     */
    public static function ruta(string $prefijo, string $proyectoId, string $tipo, string $clave): string
    {
        return self::carpeta($prefijo, $proyectoId).'/'.$tipo.'/'.$clave.'.pdf';
    }

    public static function carpeta(string $prefijo, string $proyectoId): string
    {
        return trim($prefijo, '/').'/'.$proyectoId.'/gastos-comunes';
    }
}
