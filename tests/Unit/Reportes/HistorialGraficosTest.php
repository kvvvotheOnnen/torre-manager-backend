<?php

namespace Tests\Unit\Reportes;

use Features\Reportes\Domain\Entities\MovimientoCambioUnidad;
use Features\Reportes\Domain\Entities\MovimientoPaquete;
use Features\Reportes\Domain\Entities\MovimientoReserva;
use Features\Reportes\Domain\Entities\MovimientoSolicitudResidente;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Entities\ReporteHistorialCambioUnidad;
use Features\Reportes\Domain\Entities\ReporteHistorialPaqueteria;
use Features\Reportes\Domain\Entities\ReporteHistorialQuincho;
use Features\Reportes\Domain\Entities\ReporteHistorialSolicitudesResidente;
use PHPUnit\Framework\TestCase;

/** Datos que alimentan los gráficos de los PDF de historial. */
class HistorialGraficosTest extends TestCase
{
    private const ZONA = 'America/Santiago';

    public function test_el_diario_agrupa_en_12_franjas_de_dos_horas(): void
    {
        $reporte = $this->paqueteria(PeriodoPagos::diario('2026-12-09', self::ZONA), [
            $this->paquete('ingreso', '2026-12-09 00:10', '101'),
            $this->paquete('ingreso', '2026-12-09 01:59', '101'),
            $this->paquete('retiro', '2026-12-09 13:00', '101'),
            $this->paquete('ingreso', '2026-12-09 23:45', '202'),
        ]);

        $serie = $reporte->actividadEnElTiempo();

        $this->assertCount(12, $serie);
        $this->assertSame(['00-02', 2], $serie[0]);
        $this->assertSame(['12-14', 1], $serie[6]);
        $this->assertSame(['22-24', 1], $serie[11]);
        $this->assertSame(4, array_sum(array_column($serie, 1)));
    }

    public function test_el_mensual_tiene_un_valor_por_dia_del_mes(): void
    {
        $febrero = $this->paqueteria(PeriodoPagos::mesCalendario('2027-02', self::ZONA), [
            $this->paquete('ingreso', '2027-02-01 10:00', '101'),
            $this->paquete('ingreso', '2027-02-28 10:00', '101'),
            $this->paquete('retiro', '2027-02-28 18:00', '101'),
        ]);
        $diciembre = $this->paqueteria(PeriodoPagos::mesCalendario('2026-12', self::ZONA), []);

        $serie = $febrero->actividadEnElTiempo();
        $this->assertCount(28, $serie);
        $this->assertSame(['1', 1], $serie[0]);
        $this->assertSame(['28', 2], $serie[27]);
        $this->assertCount(31, $diciembre->actividadEnElTiempo());
    }

    public function test_ranking_de_unidades_cuenta_solo_ingresos_y_corta_en_cinco(): void
    {
        $movimientos = [];
        foreach (['101' => 3, '202' => 5, '303' => 1, '404' => 2, '505' => 2, '606' => 4] as $unidad => $cantidad) {
            for ($i = 0; $i < $cantidad; $i++) {
                $movimientos[] = $this->paquete('ingreso', '2026-12-09 10:00', (string) $unidad);
            }
        }
        $movimientos[] = $this->paquete('retiro', '2026-12-09 11:00', '303');
        $movimientos[] = $this->paquete('retiro', '2026-12-09 11:00', '303');

        $ranking = $this->paqueteria(PeriodoPagos::diario('2026-12-09', self::ZONA), $movimientos)
            ->unidadesConMasIngresos();

        $this->assertSame([['202', 5], ['606', 4], ['101', 3], ['404', 2], ['505', 2]], $ranking);
    }

    public function test_solicitudes_por_espacio_ordenadas_de_mas_a_menos(): void
    {
        $reporte = new ReporteHistorialQuincho('Proyecto', PeriodoPagos::diario('2026-12-09', self::ZONA), [
            $this->reserva(MovimientoReserva::SOLICITUD, 'Piscina'),
            $this->reserva(MovimientoReserva::SOLICITUD, 'Quincho'),
            $this->reserva(MovimientoReserva::SOLICITUD, 'Quincho'),
            $this->reserva(MovimientoReserva::APROBACION, 'Piscina'),
        ]);

        $this->assertSame([['Quincho', 2], ['Piscina', 1]], $reporte->solicitudesPorEspacio());
        $this->assertSame(4, array_sum(array_column($reporte->actividadEnElTiempo(), 1)));
    }

    public function test_cambio_de_unidad_cuenta_entradas_salidas_tipos_y_agrupaciones(): void
    {
        $periodo = PeriodoPagos::diario('2026-12-09', self::ZONA);
        $reporte = new ReporteHistorialCambioUnidad('Proyecto', $periodo, [
            // Cambio dentro de la misma torre: la agrupación cuenta una vez.
            new MovimientoCambioUnidad('mover', '2026-12-09 09:00', 'Ana', 'Torre A · 101', 'Torre A · 102', ['Torre A'], null, 1, 1, 3),
            new MovimientoCambioUnidad('mover', '2026-12-09 10:00', 'Beto', 'Torre A · 201', 'Torre B · 301', ['Torre A', 'Torre B'], null, 1, 1),
            new MovimientoCambioUnidad('liberar', '2026-12-09 11:00', 'Caro, Dani', 'Torre B · 401', null, ['Torre B'], null, 0, 2),
            new MovimientoCambioUnidad('anexar', '2026-12-09 23:00', 'Eli', 'Torre A · 501', null, ['Torre A'], null, 1, 0),
        ]);

        $this->assertSame(3, $reporte->entradas());
        $this->assertSame(4, $reporte->salidas());
        $this->assertSame(2, $reporte->ocupantesLiberados());
        $this->assertSame(3, $reporte->reasignaciones());
        $this->assertSame([['Cambio de unidad', 2], ['Liberación', 1], ['Anexo', 1]], $reporte->cambiosPorTipo());
        $this->assertSame([['Torre A', 3], ['Torre B', 2]], $reporte->agrupacionesConMasCambios());
        $this->assertSame(['22-24', 1], $reporte->actividadEnElTiempo()[11]);
    }

    public function test_solicitudes_de_residente_cuentan_vinculos_origenes_y_tiempo_de_respuesta(): void
    {
        $periodo = PeriodoPagos::diario('2026-12-09', self::ZONA);
        $recibida = static fn (string $vinculo, string $origen, int $personas): MovimientoSolicitudResidente => new MovimientoSolicitudResidente('recepcion', '2026-12-09 09:00', 'Persona', $personas, 0, $vinculo, $origen, 'Torre A · 101');
        $reporte = new ReporteHistorialSolicitudesResidente('Proyecto', $periodo, [
            $recibida('arrendatario', 'autoregistro', 2),
            $recibida('arrendatario', 'conserje', 1),
            $recibida('propietario', 'autoregistro', 3),
            new MovimientoSolicitudResidente('aprobacion', '2026-12-09 10:00', 'Persona', 1, 0, 'propietario', 'autoregistro', 'Torre A · 101', horasRespuesta: 2.0),
            new MovimientoSolicitudResidente('rechazo', '2026-12-09 11:00', 'Persona', 1, 0, 'residente', 'seeder', 'Torre A · 101', horasRespuesta: 6.0),
        ], pendientesAlCierre: 4);

        $this->assertSame(6, $reporte->personasRecibidas());
        $this->assertSame(4, $reporte->pendientesAlCierre());
        $this->assertSame(4.0, $reporte->tiempoRespuestaPromedioHoras());
        $this->assertSame([['Arrendatario', 2], ['Propietario', 1]], $reporte->solicitudesPorVinculo());
        $this->assertSame([['Autorregistro', 2], ['Conserje', 1]], $reporte->solicitudesPorOrigen());
        $this->assertNull((new ReporteHistorialSolicitudesResidente('Proyecto', $periodo, []))->tiempoRespuestaPromedioHoras());
    }

    public function test_reporte_vacio_entrega_series_en_cero(): void
    {
        $reporte = $this->paqueteria(PeriodoPagos::diario('2026-12-09', self::ZONA), []);

        $this->assertSame(0, array_sum(array_column($reporte->actividadEnElTiempo(), 1)));
        $this->assertSame([], $reporte->unidadesConMasIngresos());
    }

    /** @param  MovimientoPaquete[]  $movimientos */
    private function paqueteria(PeriodoPagos $periodo, array $movimientos): ReporteHistorialPaqueteria
    {
        return new ReporteHistorialPaqueteria('Proyecto', $periodo, $movimientos, 0);
    }

    private function paquete(string $tipo, string $fechaHora, string $unidad): MovimientoPaquete
    {
        return new MovimientoPaquete($tipo, $fechaHora, $unidad, 'Caja', null, null, null);
    }

    private function reserva(string $tipo, string $espacio): MovimientoReserva
    {
        return new MovimientoReserva($tipo, '2026-12-09 10:00', $espacio, '2026-12-20', '101', 'Responsable');
    }
}
