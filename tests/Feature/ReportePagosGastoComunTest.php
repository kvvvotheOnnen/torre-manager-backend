<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\ConfiguracionGastoComun;
use App\Models\MultaGastoComun;
use App\Models\PagoGastoComun;
use App\Models\PeriodoGastoComun;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\User;
use Carbon\Carbon;
use Features\Reportes\Domain\Entities\FilaPagoGastoComun;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;
use Features\Reportes\Domain\UseCases\ConsultarPagosGastoComunUseCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Reporte PDF mensual de pagos de gasto común. El período de un mes va desde
 * el día de corte del mes anterior hasta el día previo al corte del mes.
 */
class ReportePagosGastoComunTest extends TestCase
{
    use RefreshDatabase;

    private const ZONA = 'America/Santiago';

    private int $secuencia = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('reportes');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_periodo_de_enero_con_corte_27_va_del_27_dic_al_26_ene(): void
    {
        $periodo = PeriodoPagos::mensual('2027-01', 27, self::ZONA);

        $this->assertSame('2026-12-27 00:00', $periodo->inicio()->format('Y-m-d H:i'));
        $this->assertSame('2027-01-27 00:00', $periodo->fin()->format('Y-m-d H:i'));
        $this->assertSame('27/12/2026 al 26/01/2027', $periodo->rangoLegible());
        $this->assertSame('Enero 2027', $periodo->etiqueta());
    }

    public function test_periodo_rechaza_formato_o_dia_de_corte_invalido(): void
    {
        $this->expectException(PeriodoReporteInvalidoException::class);
        PeriodoPagos::mensual('2027-13', 27, self::ZONA);
    }

    public function test_dia_de_corte_fuera_de_rango_es_invalido(): void
    {
        $this->expectException(PeriodoReporteInvalidoException::class);
        PeriodoPagos::mensual('2027-01', 31, self::ZONA);
    }

    public function test_incluye_solo_pagos_aprobados_de_la_ventana_ordenados_del_mas_antiguo(): void
    {
        [$proyecto, $unidad] = $this->estructura();

        $this->pago($proyecto, $unidad, '2026-12-26 23:59', 10000); // período anterior
        $this->pago($proyecto, $unidad, '2027-01-26 23:59', 30000, multa: 5000); // último minuto
        $this->pago($proyecto, $unidad, '2026-12-27 00:00', 20000); // primer minuto
        $this->pago($proyecto, $unidad, '2027-01-27 00:00', 40000); // período siguiente
        $this->pago($proyecto, $unidad, '2027-01-10 12:00', 50000, estado: 'rechazado');

        $reporte = $this->consultar($proyecto, '2027-01');
        $filas = $reporte->filas();

        $this->assertCount(2, $filas);
        $this->assertSame(['27/12/2026 00:00', '26/01/2027 23:59'], array_map(
            static fn (FilaPagoGastoComun $f): string => $f->pagadoEn(),
            $filas,
        ));
        $this->assertSame('Torre A - 101', $filas[0]->unidad());
        $this->assertSame(5000, $filas[1]->multa());
        $this->assertSame(25000, $filas[1]->gastoComun());
        $this->assertSame(30000, $filas[1]->total());
        $this->assertSame(5000, $reporte->totalMultas());
        $this->assertSame(45000, $reporte->totalGastoComun());
        $this->assertSame(50000, $reporte->totalPagado());
    }

    public function test_no_incluye_pagos_de_otro_proyecto(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        [$otro, $unidadOtro] = $this->estructura();
        $this->pago($proyecto, $unidad, '2027-01-05 10:00', 10000);
        $this->pago($otro, $unidadOtro, '2027-01-05 10:00', 99000);

        $this->assertCount(1, $this->consultar($proyecto, '2027-01')->filas());
    }

    public function test_el_dia_de_corte_configurado_mueve_la_ventana(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        ConfiguracionGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'dia_generacion' => 1,
            'dia_corte' => 1,
            'tasa_fondo_reserva' => 0,
            'tasa_interes_mora' => 0,
            'tarifa_m3_agua_caliente' => 0,
        ]);
        $this->pago($proyecto, $unidad, '2026-12-28 10:00', 10000);
        $this->pago($proyecto, $unidad, '2027-01-02 10:00', 20000);

        // Corte 1: enero 2027 = 01/12/2026 al 31/12/2026.
        $reporte = $this->consultar($proyecto, '2027-01');

        $this->assertSame('01/12/2026 al 31/12/2026', $reporte->periodo()->rangoLegible());
        $this->assertCount(1, $reporte->filas());
        $this->assertSame(10000, $reporte->filas()[0]->total());
    }

    public function test_mes_en_curso_entrega_vista_previa_parcial_sin_guardarla(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-10 12:00', self::ZONA));
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->pago($proyecto, $unidad, '2027-01-05 10:00', 10000);

        Sanctum::actingAs($admin);
        $respuesta = $this->get('/api/admin/reportes/gastos-comunes/2027-01/pdf', $this->cabecera($proyecto));

        $respuesta->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Reporte-Parcial', '1');
        $this->assertStringContainsString('pagos-gastos-comunes-2027-01-parcial.pdf', (string) $respuesta->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $respuesta->getContent());
        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_mes_cerrado_entrega_el_pdf_guardado_sin_regenerar(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-02-10 12:00', self::ZONA));
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->pago($proyecto, $unidad, '2027-01-05 10:00', 10000);
        Storage::disk('reportes')->put("reportes/{$proyecto->getKey()}/gastos-comunes/mensual/2027-01.pdf", '%PDF-GUARDADO');

        Sanctum::actingAs($admin);
        $respuesta = $this->get('/api/admin/reportes/gastos-comunes/2027-01/pdf', $this->cabecera($proyecto));

        $respuesta->assertOk()->assertHeader('X-Reporte-Parcial', '0');
        $this->assertSame('%PDF-GUARDADO', $respuesta->getContent());
        $this->assertStringContainsString('pagos-gastos-comunes-2027-01.pdf', (string) $respuesta->headers->get('Content-Disposition'));
    }

    public function test_mes_cerrado_sin_pdf_guardado_responde_404(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-02-10 12:00', self::ZONA));
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->pago($proyecto, $unidad, '2027-01-05 10:00', 10000);

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/reportes/gastos-comunes/2027-01/pdf', $this->cabecera($proyecto))
            ->assertNotFound()
            ->assertJsonPath('message', 'No existe un reporte guardado para este período.');
        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_mes_futuro_responde_422(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00', self::ZONA));
        [$proyecto, , $admin] = $this->estructura();

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/reportes/gastos-comunes/2027-02/pdf', $this->cabecera($proyecto))
            ->assertUnprocessable();
    }

    public function test_metricas_usan_unidades_con_boleta_y_multas_vigentes(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $agrupacion = $unidad->agrupacion;
        $otra = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => '102']);
        $sinBoleta = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => '103']);
        $tercera = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => '104']);

        // Boletas del período 2027-01 para 101, 102 y 104 (103 queda fuera de la base).
        $periodo = $this->periodoConBoletas($proyecto, '2027-01', [$unidad, $otra, $tercera]);
        $this->pagoDeBoleta($proyecto, $unidad, $periodo, '2027-01-05 10:00');

        $this->multa($proyecto, $unidad, '2027-01-02 09:00', pagadaEn: '2027-01-05 10:00'); // multada y pagó
        $this->multa($proyecto, $otra, '2026-12-20 09:00'); // vigente, sin pagar
        $this->multa($proyecto, $tercera, '2026-12-01 09:00', pagadaEn: '2026-12-15 09:00'); // pagada antes: no cuenta
        $this->multa($proyecto, $sinBoleta, '2027-01-03 09:00', eliminadaEn: '2027-01-04 09:00'); // eliminada dentro: cuenta

        $metricas = $this->consultar($proyecto, '2027-01')->metricas();

        $this->assertTrue($metricas->baseEsBoletas());
        $this->assertSame(3, $metricas->unidadesBase());
        $this->assertSame(1, $metricas->unidadesPagaron());
        $this->assertSame(2, $metricas->unidadesSinPago());
        $this->assertSame(3, $metricas->unidadesMultadas());
        $this->assertSame(1, $metricas->multadasPagaron());
        $this->assertSame(2, $metricas->multadasSinPagar());
    }

    public function test_metricas_usan_todas_las_unidades_si_no_hay_boletas(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        UnidadPrincipal::factory()->for($unidad->agrupacion)->create(['identificador' => '102']);
        $this->pago($proyecto, $unidad, '2027-01-05 10:00', 10000);

        $metricas = $this->consultar($proyecto, '2027-01')->metricas();

        $this->assertFalse($metricas->baseEsBoletas());
        $this->assertSame(2, $metricas->unidadesBase());
        $this->assertSame(1, $metricas->unidadesPagaron());
        $this->assertSame(0, $metricas->unidadesMultadas());
    }

    public function test_conserje_y_residente_no_pueden_exportar(): void
    {
        [$proyecto] = $this->estructura();

        foreach (['conserje', 'residente'] as $rol) {
            $usuario = User::factory()->create(['rol' => $rol, 'proyecto_id' => $proyecto->getKey()]);
            $usuario->proyectos()->attach($proyecto, ['rol' => $rol, 'estado' => 'activo']);

            Sanctum::actingAs($usuario);
            $this->getJson('/api/admin/reportes/gastos-comunes/2027-01/pdf', $this->cabecera($proyecto))
                ->assertForbidden();
        }
    }

    public function test_no_exporta_si_gastos_comunes_esta_deshabilitado(): void
    {
        [$proyecto, , $admin] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['gastos_comunes']]);

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/reportes/gastos-comunes/2027-01/pdf', $this->cabecera($proyecto))
            ->assertForbidden();
    }

    public function test_periodo_con_formato_invalido_no_existe(): void
    {
        [$proyecto, , $admin] = $this->estructura();

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/reportes/gastos-comunes/2027-13/pdf', $this->cabecera($proyecto))
            ->assertNotFound();
    }

    public function test_guarda_y_devuelve_el_dia_de_corte(): void
    {
        [$proyecto, , $admin] = $this->estructura();

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/gastos-comunes/configuracion', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('configuracion.dia_corte', 27);

        $this->putJson('/api/admin/gastos-comunes/configuracion', [
            'dia_generacion' => 1,
            'dia_corte' => 25,
            'tasa_fondo_reserva' => 0,
            'tasa_interes_mora' => 0,
            'tarifa_m3_agua_caliente' => 0,
            'tarifas' => [['clasificacion_id' => null, 'alicuota' => 1]],
        ], $this->cabecera($proyecto))->assertOk()->assertJsonPath('configuracion.dia_corte', 25);
    }

    private function consultar(Proyecto $proyecto, string $periodo)
    {
        return app(ConsultarPagosGastoComunUseCase::class)
            ->execute((string) $proyecto->getKey(), $periodo, self::ZONA);
    }

    /** @return array{0: Proyecto, 1: UnidadPrincipal, 2: User} */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create(['estado' => 'completo']);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidad = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => '101']);

        $admin = User::factory()->administrador()->create(['proyecto_id' => $proyecto->getKey()]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return [$proyecto, $unidad, $admin];
    }

    private function pago(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        string $pagadoEnLocal,
        int $monto,
        int $multa = 0,
        string $estado = 'aprobado',
    ): void {
        $this->secuencia++;

        $periodo = PeriodoGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'periodo' => sprintf('2000-%02d', $this->secuencia),
            'total_gastos_ordinarios' => $monto,
            'total_gastos_extraordinarios' => 0,
            'tasa_fondo_reserva' => 0,
            'tasa_interes_mora' => 0,
            'tarifa_m3_agua_caliente' => 0,
            'estado' => 'generado',
        ]);
        $boleta = BoletaGastoComun::query()->create([
            'periodo_id' => $periodo->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'estado' => $estado === 'aprobado' ? 'pagada' : 'pendiente',
        ]);

        PagoGastoComun::query()->create([
            'boleta_id' => $boleta->getKey(),
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'buy_order' => 'GC-TEST-'.$this->secuencia,
            'session_id' => 'SESSION-TEST-'.$this->secuencia,
            'monto' => $monto,
            'incluye_multas' => $multa > 0,
            'monto_multas' => $multa,
            'estado' => $estado,
            'pagado_en' => $estado === 'aprobado'
                ? Carbon::parse($pagadoEnLocal, self::ZONA)->utc()
                : null,
        ]);
    }

    /** @param UnidadPrincipal[] $unidades */
    private function periodoConBoletas(Proyecto $proyecto, string $clave, array $unidades): PeriodoGastoComun
    {
        $periodo = PeriodoGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'periodo' => $clave,
            'total_gastos_ordinarios' => 100000,
            'total_gastos_extraordinarios' => 0,
            'tasa_fondo_reserva' => 0,
            'tasa_interes_mora' => 0,
            'tarifa_m3_agua_caliente' => 0,
            'estado' => 'generado',
        ]);

        foreach ($unidades as $unidad) {
            BoletaGastoComun::query()->create([
                'periodo_id' => $periodo->getKey(),
                'unidad_principal_id' => $unidad->getKey(),
                'estado' => 'pendiente',
            ]);
        }

        return $periodo;
    }

    private function pagoDeBoleta(Proyecto $proyecto, UnidadPrincipal $unidad, PeriodoGastoComun $periodo, string $pagadoEnLocal): void
    {
        $this->secuencia++;
        $boleta = BoletaGastoComun::query()
            ->where('periodo_id', $periodo->getKey())
            ->where('unidad_principal_id', $unidad->getKey())
            ->firstOrFail();

        PagoGastoComun::query()->create([
            'boleta_id' => $boleta->getKey(),
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'buy_order' => 'GC-MET-'.$this->secuencia,
            'session_id' => 'SESSION-MET-'.$this->secuencia,
            'monto' => 20000,
            'monto_multas' => 0,
            'estado' => 'aprobado',
            'pagado_en' => Carbon::parse($pagadoEnLocal, self::ZONA)->utc(),
        ]);
    }

    private function multa(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        string $creadaEnLocal,
        ?string $pagadaEn = null,
        ?string $eliminadaEn = null,
    ): void {
        $multa = MultaGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'monto' => 5000,
            'motivo' => 'Prueba',
            'estado' => $pagadaEn ? 'pagada' : ($eliminadaEn ? 'eliminada' : 'pendiente'),
            'pagada_at' => $pagadaEn ? Carbon::parse($pagadaEn, self::ZONA)->utc() : null,
            'eliminada_at' => $eliminadaEn ? Carbon::parse($eliminadaEn, self::ZONA)->utc() : null,
        ]);
        $multa->forceFill(['created_at' => Carbon::parse($creadaEnLocal, self::ZONA)->utc()])->save();
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
