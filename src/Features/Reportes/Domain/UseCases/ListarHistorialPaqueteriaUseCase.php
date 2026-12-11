<?php

namespace Features\Reportes\Domain\UseCases;

use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\HistorialPaqueteriaGuardado;
use Features\Reportes\Domain\Entities\PeriodoPagos;

/** Lista los PDF de historial de paquetería guardados, del más reciente al más antiguo. */
final class ListarHistorialPaqueteriaUseCase
{
    public function __construct(
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    /** @return HistorialPaqueteriaGuardado[] */
    public function execute(string $proyectoId, string $prefijo, ?string $tipo = null): array
    {
        $carpeta = HistorialPaqueteriaGuardado::carpeta($prefijo, $proyectoId);
        $patron = '#^'.preg_quote($carpeta, '#').'/(diario/\d{4}-\d{2}-\d{2}|mensual/\d{4}-\d{2})\.pdf$#';
        $reportes = [];

        foreach ($this->almacen->listar($carpeta) as $ruta) {
            if (preg_match($patron, $ruta, $partes) !== 1) {
                continue;
            }

            [$tipoArchivo, $clave] = explode('/', $partes[1], 2);
            $tipoArchivo = $tipoArchivo === 'diario' ? PeriodoPagos::DIARIO : PeriodoPagos::MENSUAL;

            if ($tipo !== null && $tipo !== $tipoArchivo) {
                continue;
            }

            $reportes[] = new HistorialPaqueteriaGuardado(
                tipo: $tipoArchivo,
                clave: $clave,
                tamano: $this->almacen->tamano($ruta),
                generadoEn: $this->almacen->ultimaModificacion($ruta),
            );
        }

        usort(
            $reportes,
            static fn (HistorialPaqueteriaGuardado $a, HistorialPaqueteriaGuardado $b): int => [$b->clave(), $a->tipo()] <=> [$a->clave(), $b->tipo()],
        );

        return $reportes;
    }
}
