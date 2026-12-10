<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReportePagosGuardado;

/** Lista los PDF de pagos guardados de un proyecto, del más reciente al más antiguo. */
final class ListarReportesPagosGastoComunUseCase
{
    public function __construct(
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    /** @return ReportePagosGuardado[] */
    public function execute(string $proyectoId, string $prefijo): array
    {
        $carpeta = ReportePagosGuardado::carpeta($prefijo, $proyectoId);
        $patron = '#^'.preg_quote($carpeta, '#').'/(diario/\d{4}-\d{2}-\d{2}|mensual/\d{4}-\d{2})\.pdf$#';
        $reportes = [];

        foreach ($this->almacen->listar($carpeta) as $ruta) {
            if (preg_match($patron, $ruta, $partes) !== 1) {
                continue;
            }

            [$tipo, $clave] = explode('/', $partes[1], 2);
            $reportes[] = new ReportePagosGuardado(
                tipo: $tipo === 'diario' ? PeriodoPagos::DIARIO : PeriodoPagos::MENSUAL,
                clave: $clave,
                tamano: $this->almacen->tamano($ruta),
                generadoEn: $this->almacen->ultimaModificacion($ruta),
            );
        }

        usort(
            $reportes,
            static fn (ReportePagosGuardado $a, ReportePagosGuardado $b): int => [$b->clave(), $a->tipo()] <=> [$a->clave(), $b->tipo()],
        );

        return $reportes;
    }
}
