<?php

namespace Features\Reportes\Domain\UseCases;

use DateTimeImmutable;
use Features\Reportes\Domain\Contracts\AlmacenReportesInterface;
use Features\Reportes\Domain\Entities\HistorialQuinchoGuardado;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;

/**
 * Recupera el PDF de un día o mes ya terminado: si no estaba guardado lo
 * genera y guarda; si ya existía lo deja como está.
 */
final class RecuperarHistorialQuinchoUseCase
{
    public function __construct(
        private readonly ConsultarHistorialQuinchoUseCase $consultar,
        private readonly GuardarHistorialQuinchoUseCase $guardar,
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
    ): HistorialQuinchoGuardado {
        $periodo = $this->consultar->rango($tipo, $clave, $zona);

        if ($periodo->fin() > $ahora) {
            throw PeriodoReporteInvalidoException::porNoCerrado($clave);
        }

        $this->guardar->execute($proyectoId, $periodo->tipo(), $periodo->clave(), $zona, $prefijo);
        $ruta = HistorialQuinchoGuardado::ruta($prefijo, $proyectoId, $periodo->tipo(), $periodo->clave());

        return new HistorialQuinchoGuardado(
            tipo: $periodo->tipo(),
            clave: $periodo->clave(),
            tamano: $this->almacen->tamano($ruta),
            generadoEn: $this->almacen->ultimaModificacion($ruta),
        );
    }
}
