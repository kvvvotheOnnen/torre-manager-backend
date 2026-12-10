<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\HistorialCambioUnidadResidente;
use App\Models\MultaGastoComun;
use App\Models\PagoGastoComun;
use App\Models\Paquete;
use App\Models\PeriodoGastoComun;
use App\Models\Proyecto;
use App\Models\ReporteDiario;
use App\Models\SolicitudResidente;
use App\Models\UnidadPrincipal;
use App\Models\UnidadUsuario;
use App\Models\User;
use App\Models\Votacion;
use App\Models\VotacionOpcion;
use App\Models\VotacionVoto;
use Features\Reportes\Domain\Contracts\GeneradorPdfReporteInterface;
use Features\Reportes\Domain\Entities\ContenidoReporteDiario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

class ReportesDiariosTest extends TestCase
{
    use RefreshDatabase;

    private const FECHA = '2026-12-10';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00:00', 'America/Santiago'));
        Storage::fake('reportes');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_genera_reporte_diario_con_pdf_y_metricas(): void
    {
        [$proyecto, $unidad, $admin, $residente] = $this->estructura();

        $this->crearEventos($proyecto, $unidad, $admin, $residente);

        $this->artisan('reportes:generar-diario', [
            '--fecha' => self::FECHA,
            '--proyecto' => $proyecto->getKey(),
        ])->assertSuccessful();

        $reporte = ReporteDiario::query()->firstOrFail();

        $this->assertSame('generado', $reporte->estado);
        $this->assertSame('automatico', $reporte->origen);
        $this->assertSame(self::FECHA, $reporte->fecha->format('Y-m-d'));
        $this->assertSame(1, $reporte->datos['resumen']['multas']);
        $this->assertSame(1, $reporte->datos['resumen']['pagos_gastos_comunes']);
        $this->assertSame(1, $reporte->datos['resumen']['solicitudes_creadas']);
        $this->assertSame(1, $reporte->datos['resumen']['solicitudes_decididas']);
        $this->assertSame(2, $reporte->datos['resumen']['cambios_unidad']);
        $this->assertSame(1, $reporte->datos['resumen']['paquetes_recibidos']);
        $this->assertSame(1, $reporte->datos['resumen']['paquetes_retirados']);
        $this->assertSame(1, $reporte->datos['resumen']['votaciones_iniciadas']);
        $this->assertSame(1, $reporte->datos['resumen']['votos']);

        $cambios = $reporte->datos['cambios_unidad'];
        $this->assertStringContainsString('Residente: Residente Demo', $cambios[0]['detalle']);
        $this->assertStringContainsString('Desde: Torre A · Torre A-101', $cambios[0]['detalle']);
        $this->assertStringContainsString('Hacia: Torre A · Torre A-202', $cambios[0]['detalle']);
        $this->assertStringContainsString('Reservas reasignadas: 1', $cambios[0]['detalle']);
        $this->assertStringContainsString('Paquetes reasignados: 2', $cambios[0]['detalle']);
        $this->assertStringNotContainsString('{', $cambios[0]['detalle']);
        $this->assertStringNotContainsString('unidad_principal_id', $cambios[0]['detalle']);
        $this->assertStringNotContainsString('10000000-8', $cambios[0]['detalle']);
        $this->assertSame('Liberación de unidad', $cambios[1]['tipo']);
        $this->assertStringContainsString('Ocupantes: 2', $cambios[1]['detalle']);
        $this->assertStringContainsString('Residente Demo', $cambios[1]['detalle']);
        $this->assertArrayNotHasKey('opcion', $reporte->datos['votos'][0]);

        $ruta = 'reportes/'.$proyecto->getKey().'/'.self::FECHA.'.pdf';
        $this->assertTrue(Storage::disk('reportes')->exists($ruta));
        $this->assertStringStartsWith(
            '%PDF',
            Storage::disk('reportes')->get($ruta),
        );

        $textoPdf = (new Parser)
            ->parseFile(Storage::disk('reportes')->path($ruta))
            ->getText();

        $this->assertStringContainsString('Residente: Residente Demo', $textoPdf);
        $this->assertStringContainsString('Cambio de unidad', $textoPdf);
        $this->assertStringContainsString('Liberación de unidad', $textoPdf);
        $this->assertStringNotContainsString('unidad_principal_id', $textoPdf);
        $this->assertStringNotContainsString('vinculo_origen_id', $textoPdf);
        $this->assertStringNotContainsString('10000000-8', $textoPdf);
        $this->assertStringNotContainsString('Opción', $textoPdf);
    }

    public function test_lista_y_descarga_el_reporte_para_el_admin_del_proyecto(): void
    {
        [$proyecto, $unidad, $admin, $residente] = $this->estructura();
        $this->crearEventos($proyecto, $unidad, $admin, $residente);

        $this->artisan('reportes:generar-diario', [
            '--fecha' => self::FECHA,
            '--proyecto' => $proyecto->getKey(),
        ])->assertSuccessful();

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/reportes-diarios?fecha='.self::FECHA, $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('reportes.0.fecha', self::FECHA)
            ->assertJsonPath('reportes.0.estado', 'generado');

        $this->get(
            '/api/admin/reportes-diarios/'.self::FECHA.'/descargar',
            $this->cabecera($proyecto),
        )->assertOk()->assertHeader('Content-Type', 'application/pdf');

        Sanctum::actingAs($residente);

        $this->getJson('/api/admin/reportes-diarios', $this->cabecera($proyecto))
            ->assertForbidden();
    }

    public function test_regenera_el_reporte_con_datos_actualizados(): void
    {
        [$proyecto, $unidad, $admin, $residente] = $this->estructura();
        $this->crearEventos($proyecto, $unidad, $admin, $residente);

        $this->artisan('reportes:generar-diario', [
            '--fecha' => self::FECHA,
            '--proyecto' => $proyecto->getKey(),
        ])->assertSuccessful();

        MultaGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'monto' => 50000,
            'motivo' => 'Ruidos molestos reincidentes',
            'estado' => 'pendiente',
            'created_by' => $admin->getKey(),
        ]);

        $this->artisan('reportes:generar-diario', [
            '--fecha' => self::FECHA,
            '--proyecto' => $proyecto->getKey(),
            '--force' => true,
        ])->assertSuccessful();

        $reporte = ReporteDiario::query()->firstOrFail();

        $this->assertSame(1, ReporteDiario::query()->count());
        $this->assertSame(2, $reporte->datos['resumen']['multas']);
    }

    public function test_recupera_reporte_historico_desde_s3_sin_reconstruir(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 12:00:00', 'America/Santiago'));

        [$proyecto, , $admin] = $this->estructura();
        $ruta = 'reportes/'.$proyecto->getKey().'/'.self::FECHA.'.pdf';
        $contenido = '%PDF-1.4 reporte original';
        Storage::disk('reportes')->put($ruta, $contenido);

        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/reportes-diarios/'.self::FECHA.'/generar',
            ['forzar' => true],
            $this->cabecera($proyecto),
        )->assertOk();

        $reporte = ReporteDiario::query()->firstOrFail();

        $this->assertSame('generado', $reporte->estado);
        $this->assertSame('recuperado_s3', $reporte->origen);
        $this->assertSame($ruta, $reporte->ruta);
        $this->assertSame(strlen($contenido), $reporte->tamano);

        $this->postJson(
            '/api/admin/reportes-diarios/'.self::FECHA.'/generar',
            ['forzar' => true],
            $this->cabecera($proyecto),
        )->assertOk();

        $this->assertSame(1, ReporteDiario::query()->count());
        $this->assertSame(
            $contenido,
            Storage::disk('reportes')->get($ruta),
        );
    }

    public function test_no_recupera_fecha_pasada_si_no_existe_pdf_original(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 12:00:00', 'America/Santiago'));

        [$proyecto, , $admin] = $this->estructura();
        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/reportes-diarios/'.self::FECHA.'/generar',
            [],
            $this->cabecera($proyecto),
        )->assertNotFound();

        $this->assertSame(0, ReporteDiario::query()->count());
    }

    public function test_no_permite_generar_reportes_para_fechas_futuras(): void
    {
        [$proyecto, , $admin] = $this->estructura();
        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/reportes-diarios/2026-12-11/generar',
            [],
            $this->cabecera($proyecto),
        )->assertStatus(422);

        $this->assertSame(0, ReporteDiario::query()->count());
    }

    public function test_no_permite_generar_el_reporte_del_dia_actual_por_api(): void
    {
        [$proyecto, , $admin] = $this->estructura();
        Sanctum::actingAs($admin);

        $this->postJson(
            '/api/admin/reportes-diarios/'.self::FECHA.'/generar',
            [],
            $this->cabecera($proyecto),
        )->assertStatus(422);

        $this->assertSame(0, ReporteDiario::query()->count());
    }

    public function test_genera_vista_previa_sin_persistir_ni_guardar_en_disco(): void
    {
        [$proyecto, $unidad, $admin, $residente] = $this->estructura();
        $this->crearEventos($proyecto, $unidad, $admin, $residente);

        Sanctum::actingAs($admin);

        $response = $this->get(
            '/api/admin/reportes-diarios/'.self::FECHA.'/vista-previa',
            $this->cabecera($proyecto),
        );

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $this->assertSame(0, ReporteDiario::query()->count());
        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_vista_previa_solo_esta_disponible_para_el_dia_actual(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 12:00:00', 'America/Santiago'));

        [$proyecto, , $admin] = $this->estructura();
        Sanctum::actingAs($admin);

        $this->get(
            '/api/admin/reportes-diarios/'.self::FECHA.'/vista-previa',
            $this->cabecera($proyecto),
        )->assertStatus(422);
    }

    public function test_descargar_fecha_pasada_recupera_metadata_desde_el_almacenamiento(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 12:00:00', 'America/Santiago'));

        [$proyecto, , $admin] = $this->estructura();
        $ruta = 'reportes/'.$proyecto->getKey().'/'.self::FECHA.'.pdf';
        $contenido = '%PDF-1.4 recuperado desde el respaldo';
        Storage::disk('reportes')->put($ruta, $contenido);

        Sanctum::actingAs($admin);

        $response = $this->get(
            '/api/admin/reportes-diarios/'.self::FECHA.'/descargar',
            $this->cabecera($proyecto),
        );

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($contenido, (string) $response->getContent());

        $reporte = ReporteDiario::query()->firstOrFail();

        $this->assertSame('generado', $reporte->estado);
        $this->assertSame('recuperado_s3', $reporte->origen);
        $this->assertSame($ruta, $reporte->ruta);
    }

    public function test_regeneracion_fallida_conserva_el_reporte_valido(): void
    {
        [$proyecto, $unidad, $admin, $residente] = $this->estructura();
        $this->crearEventos($proyecto, $unidad, $admin, $residente);

        $this->artisan('reportes:generar-diario', [
            '--fecha' => self::FECHA,
            '--proyecto' => $proyecto->getKey(),
        ])->assertSuccessful();

        $original = ReporteDiario::query()->firstOrFail();
        $rutaOriginal = $original->ruta;
        $datosOriginales = $original->datos;

        $this->app->instance(GeneradorPdfReporteInterface::class, new class implements GeneradorPdfReporteInterface
        {
            public function generar(ContenidoReporteDiario $contenido, bool $parcial = false): string
            {
                throw new RuntimeException('Fallo simulado de generación.');
            }
        });

        $this->artisan('reportes:generar-diario', [
            '--fecha' => self::FECHA,
            '--proyecto' => $proyecto->getKey(),
            '--force' => true,
        ])->assertSuccessful();

        $reporte = ReporteDiario::query()->firstOrFail();

        $this->assertSame('generado', $reporte->estado);
        $this->assertSame($rutaOriginal, $reporte->ruta);
        $this->assertSame($datosOriginales, $reporte->datos);
        $this->assertTrue(Storage::disk('reportes')->exists($rutaOriginal));
    }

    public function test_reconcilia_metadata_desde_los_pdfs_existentes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 12:00:00', 'America/Santiago'));

        [$proyecto] = $this->estructura();
        $ruta = 'reportes/'.$proyecto->getKey().'/'.self::FECHA.'.pdf';
        Storage::disk('reportes')->put($ruta, '%PDF-1.4 respaldo');

        $this->artisan('reportes:reconciliar-s3', [
            '--proyecto' => $proyecto->getKey(),
            '--fecha' => self::FECHA,
        ])->assertSuccessful();

        $reporte = ReporteDiario::query()->firstOrFail();

        $this->assertSame(self::FECHA, $reporte->fecha->format('Y-m-d'));
        $this->assertSame('generado', $reporte->estado);
        $this->assertSame('recuperado_s3', $reporte->origen);
        $this->assertSame($ruta, $reporte->ruta);
    }

    public function test_generar_dos_veces_no_duplica_el_reporte(): void
    {
        [$proyecto, $unidad, $admin, $residente] = $this->estructura();
        $this->crearEventos($proyecto, $unidad, $admin, $residente);

        $this->artisan('reportes:generar-diario', [
            '--fecha' => self::FECHA,
            '--proyecto' => $proyecto->getKey(),
        ])->assertSuccessful();

        $this->artisan('reportes:generar-diario', [
            '--fecha' => self::FECHA,
            '--proyecto' => $proyecto->getKey(),
        ])->assertSuccessful();

        $this->assertSame(1, ReporteDiario::query()->count());
    }

    /** @return array{0: Proyecto, 1: UnidadPrincipal, 2: User, 3: User} */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create(['estado' => 'completo']);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidad = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => 'Torre A-101']);

        $admin = User::factory()->administrador()->create(['proyecto_id' => $proyecto->getKey()]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        $residente = User::factory()->create([
            'nombre' => 'Residente Demo',
            'rol' => 'residente',
            'proyecto_id' => $proyecto->getKey(),
        ]);
        $residente->proyectos()->attach($proyecto, ['rol' => 'residente', 'estado' => 'activo']);
        UnidadUsuario::query()->create([
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $residente->getKey(),
            'tipo_vinculo' => 'residente',
            'fecha_inicio' => self::FECHA,
            'es_actual' => true,
        ]);

        return [$proyecto, $unidad, $admin, $residente];
    }

    private function crearEventos(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        User $admin,
        User $residente,
    ): void {
        MultaGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'monto' => 30000,
            'motivo' => 'Ruidos molestos',
            'estado' => 'pendiente',
            'created_by' => $admin->getKey(),
        ]);

        $periodo = PeriodoGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'periodo' => '2026-12',
            'total_gastos_ordinarios' => 100000,
            'total_gastos_extraordinarios' => 0,
            'tasa_fondo_reserva' => 0,
            'tasa_interes_mora' => 0,
            'tarifa_m3_agua_caliente' => 0,
            'estado' => 'generado',
        ]);

        $boleta = BoletaGastoComun::query()->create([
            'periodo_id' => $periodo->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'estado' => 'pagada',
        ]);

        PagoGastoComun::query()->create([
            'boleta_id' => $boleta->getKey(),
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'usuario_id' => $residente->getKey(),
            'buy_order' => 'GC-REPORTE-1',
            'session_id' => 'SESSION-REPORTE-1',
            'monto' => 100000,
            'estado' => 'aprobado',
            'pagado_en' => now(),
        ]);

        SolicitudResidente::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'tipo_solicitud' => 'propietario',
            'origen' => 'autoregistro',
            'estado' => 'rechazada',
            'motivo_rechazo' => 'Documentación incompleta',
            'solicitado_por_id' => $residente->getKey(),
            'decidido_por_id' => $admin->getKey(),
            'decidido_at' => now(),
        ]);

        HistorialCambioUnidadResidente::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $admin->getKey(),
            'tipo' => 'mover',
            'resumen' => 'Residente Demo se movió de Torre A-101 a Torre A-202.',
            'datos' => [
                'residente' => [
                    'usuario_id' => $residente->getKey(),
                    'nombre' => 'Residente Demo',
                    'rut' => '10000000-8',
                    'tipo_vinculo' => 'arrendatario',
                ],
                'origen' => [
                    'unidad_principal_id' => $unidad->getKey(),
                    'identificador' => 'Torre A-101',
                    'agrupacion' => 'Torre A',
                ],
                'destino' => [
                    'unidad_principal_id' => '999',
                    'identificador' => 'Torre A-202',
                    'agrupacion' => 'Torre A',
                ],
                'vinculo_origen_id' => '1',
                'vinculo_destino_id' => '2',
                'reasignaciones' => [
                    'reservas' => ['cantidad' => 1, 'ids' => ['r1']],
                    'paquetes' => ['cantidad' => 2, 'ids' => ['p1', 'p2']],
                ],
            ],
        ]);

        HistorialCambioUnidadResidente::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $admin->getKey(),
            'tipo' => 'liberar',
            'resumen' => 'Unidad Torre A-101 liberada.',
            'datos' => [
                'unidad' => [
                    'unidad_principal_id' => $unidad->getKey(),
                    'identificador' => 'Torre A-101',
                    'agrupacion' => 'Torre A',
                ],
                'ocupantes' => [
                    ['nombre' => 'Residente Demo'],
                    ['nombre' => 'Ocupante Dos'],
                ],
            ],
        ]);

        Paquete::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'residente_id' => $residente->getKey(),
            'descripcion' => 'Caja de prueba',
            'remitente' => 'Chilexpress',
            'fecha_recepcion' => now(),
            'fecha_retiro' => now(),
            'estado' => 'retirado',
            'retirado_por_nombre' => 'Residente Demo',
            'registrado_por' => $admin->getKey(),
        ]);

        $votacion = Votacion::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'titulo' => 'Votación de prueba',
            'descripcion' => 'Decisión de prueba',
            'fecha_inicio' => self::FECHA,
            'fecha_fin' => self::FECHA,
            'created_by' => $admin->getKey(),
        ]);

        $opcion = VotacionOpcion::query()->create([
            'votacion_id' => $votacion->getKey(),
            'etiqueta' => 'A favor',
            'orden' => 1,
        ]);

        VotacionVoto::query()->create([
            'votacion_id' => $votacion->getKey(),
            'opcion_id' => $opcion->getKey(),
            'usuario_id' => $residente->getKey(),
        ]);
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
