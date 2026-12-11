<?php

namespace Features\Reportes\Domain\UseCases;

use DateTimeImmutable;
use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\HistorialSolicitudesResidenteGuardado;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;

/**
 * Recupera el PDF de un día o mes ya terminado: si no estaba guardado lo
 * genera y guarda; si ya existía lo deja como está.
 */
final class RecuperarHistorialSolicitudesResidenteUseCase
{
    public function __construct(
        private readonly ConsultarHistorialSolicitudesResidenteUseCase $consultar,
        private readonly GuardarHistorialSolicitudesResidenteUseCase $guardar,
        private readonly AlmacenReportesInterface $almacen,
    ) {}

    /** @throws PeriodoReporteInvalidoException si el período no existe o aún no termina */
    public function execute(
        string $proyectoId,
        string $tipo,
        string $clave,
        string $zona,
        string $prefijo,
        DateTimeImmutable $ahora,
    ): HistorialSolicitudesResidenteGuardado {
        $periodo = $this->consultar->rango($tipo, $clave, $zona);

        if ($periodo->fin() > $ahora) {
            throw PeriodoReporteInvalidoException::porNoCerrado($clave);
        }

        $this->guardar->execute($proyectoId, $periodo->tipo(), $periodo->clave(), $zona, $prefijo);
        $ruta = HistorialSolicitudesResidenteGuardado::ruta($prefijo, $proyectoId, $periodo->tipo(), $periodo->clave());

        return new HistorialSolicitudesResidenteGuardado(
            tipo: $periodo->tipo(),
            clave: $periodo->clave(),
            tamano: $this->almacen->tamano($ruta),
            generadoEn: $this->almacen->ultimaModificacion($ruta),
        );
    }
}
