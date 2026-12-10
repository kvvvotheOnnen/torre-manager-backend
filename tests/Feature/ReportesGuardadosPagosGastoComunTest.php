<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\ConfiguracionGastoComun;
use App\Models\PagoGastoComun;
use App\Models\PeriodoGastoComun;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\User;
use Carbon\Carbon;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Features\Reportes\Domain\Exceptions\PeriodoReporteInvalidoException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Reportes PDF de pagos de gasto común guardados automáticamente: el diario
 * de ayer y, el día de corte del proyecto, el mensual que acaba de cerrar.
 */
class ReportesGuardadosPagosGastoComunTest extends TestCase
{
    use RefreshDatabase;

    private const ZONA = 'America/Santiago';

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

    public function test_periodo_diario_cubre_un_dia_calendario(): void
    {
        $periodo = PeriodoPagos::diario('2026-12-09', self::ZONA);

        $this->assertSame('2026-12-09 00:00', $periodo->inicio()->format('Y-m-d H:i'));
        $this->assertSame('2026-12-10 00:00', $periodo->fin()->format('Y-m-d H:i'));
        $this->assertSame('09/12/2026', $periodo->rangoLegible());
        $this->assertNull($periodo->diaCorte());
    }

    public function test_periodo_diario_rechaza_fecha_inexistente(): void
    {
        $this->expectException(PeriodoReporteInvalidoException::class);
        PeriodoPagos::diario('2026-02-30', self::ZONA);
    }

    public function test_un_dia_comun_guarda_solo_el_diario_de_ayer(): void
    {
        $this->ahora('2026-12-10 00:20');
        [$proyecto, $unidad] = $this->estructura();
        $this->pago($proyecto, $unidad, '2026-12-09 15:00');

        $this->artisan('reportes:generar-pagos-gastos-comunes')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/gastos-comunes";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2026-12-09.pdf");
        $this->assertSame([], Storage::disk('reportes')->files("{$carpeta}/mensual"));
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('reportes')->get("{$carpeta}/diario/2026-12-09.pdf"));
    }

    public function test_el_dia_de_corte_guarda_tambien_el_mensual_que_cierra(): void
    {
        $this->ahora('2027-01-27 00:20');
        [$proyecto] = $this->estructura();

        $this->artisan('reportes:generar-pagos-gastos-comunes')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/gastos-comunes";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2027-01-26.pdf");
        Storage::disk('reportes')->assertExists("{$carpeta}/mensual/2027-01.pdf");
    }

    public function test_respeta_el_dia_de_corte_configurado(): void
    {
        [$proyecto] = $this->estructura();
        ConfiguracionGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'dia_generacion' => 1,
            'dia_corte' => 5,
            'tasa_fondo_reserva' => 0,
            'tasa_interes_mora' => 0,
            'tarifa_m3_agua_caliente' => 0,
        ]);
        $carpeta = "reportes/{$proyecto->getKey()}/gastos-comunes/mensual";

        $this->ahora('2027-01-27 00:20');
        $this->artisan('reportes:generar-pagos-gastos-comunes')->assertSuccessful();
        $this->assertSame([], Storage::disk('reportes')->files($carpeta));

        $this->ahora('2027-02-05 00:20');
        $this->artisan('reportes:generar-pagos-gastos-comunes')->assertSuccessful();
        Storage::disk('reportes')->assertExists("{$carpeta}/2027-02.pdf");
    }

    public function test_no_regenera_un_reporte_existente_salvo_con_force(): void
    {
        $this->ahora('2026-12-10 00:20');
        [$proyecto] = $this->estructura();
        $ruta = "reportes/{$proyecto->getKey()}/gastos-comunes/diario/2026-12-09.pdf";
        Storage::disk('reportes')->put($ruta, 'ORIGINAL');

        $this->artisan('reportes:generar-pagos-gastos-comunes --tipo=diario')->assertSuccessful();
        $this->assertSame('ORIGINAL', Storage::disk('reportes')->get($ruta));

        $this->artisan('reportes:generar-pagos-gastos-comunes --tipo=diario --force')->assertSuccessful();
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('reportes')->get($ruta));
    }

    public function test_omite_proyectos_con_gastos_comunes_deshabilitado(): void
    {
        $this->ahora('2026-12-10 00:20');
        [$proyecto] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['gastos_comunes']]);

        $this->artisan('reportes:generar-pagos-gastos-comunes')->assertSuccessful();

        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_tipo_invalido_falla(): void
    {
        $this->artisan('reportes:generar-pagos-gastos-comunes --tipo=semanal')->assertFailed();
    }

    public function test_administrador_lista_y_descarga_los_guardados(): void
    {
        [$proyecto, , $admin] = $this->estructura();
        $carpeta = "reportes/{$proyecto->getKey()}/gastos-comunes";
        Storage::disk('reportes')->put("{$carpeta}/mensual/2026-12.pdf", '%PDF-dic');
        Storage::disk('reportes')->put("{$carpeta}/mensual/2027-01.pdf", '%PDF-ene');
        Storage::disk('reportes')->put("{$carpeta}/diario/2026-12-09.pdf", '%PDF-dia');
        Storage::disk('reportes')->put("{$carpeta}/otro.txt", 'x');

        Sanctum::actingAs($admin);
        $lista = $this->getJson('/api/admin/reportes/gastos-comunes/guardados', $this->cabecera($proyecto))
            ->assertOk();

        $this->assertSame(
            [['mensual', '2027-01'], ['diario', '2026-12-09'], ['mensual', '2026-12']],
            array_map(static fn (array $r): array => [$r['tipo'], $r['clave']], $lista->json('reportes')),
        );

        $descarga = $this->get('/api/admin/reportes/gastos-comunes/guardados/mensual/2027-01/descargar', $this->cabecera($proyecto));
        $descarga->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('%PDF-ene', $descarga->getContent());
    }

    public function test_descargar_un_reporte_inexistente_responde_404(): void
    {
        [$proyecto, , $admin] = $this->estructura();

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/reportes/gastos-comunes/guardados/diario/2026-12-09/descargar', $this->cabecera($proyecto))
            ->assertNotFound();
        $this->getJson('/api/admin/reportes/gastos-comunes/guardados/mensual/2026-12-09/descargar', $this->cabecera($proyecto))
            ->assertNotFound();
    }

    public function test_no_lista_reportes_de_otro_proyecto(): void
    {
        [$proyecto, , $admin] = $this->estructura();
        [$otro] = $this->estructura();
        Storage::disk('reportes')->put("reportes/{$otro->getKey()}/gastos-comunes/mensual/2027-01.pdf", '%PDF');

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/reportes/gastos-comunes/guardados', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(0, 'reportes');
    }

    public function test_conserje_residente_y_modulo_deshabilitado_no_acceden(): void
    {
        [$proyecto, , $admin] = $this->estructura();

        foreach (['conserje', 'residente'] as $rol) {
            $usuario = User::factory()->create(['rol' => $rol, 'proyecto_id' => $proyecto->getKey()]);
            $usuario->proyectos()->attach($proyecto, ['rol' => $rol, 'estado' => 'activo']);

            Sanctum::actingAs($usuario);
            $this->getJson('/api/admin/reportes/gastos-comunes/guardados', $this->cabecera($proyecto))
                ->assertForbidden();
        }

        $proyecto->update(['modulos_deshabilitados' => ['gastos_comunes']]);
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/reportes/gastos-comunes/guardados', $this->cabecera($proyecto))
            ->assertForbidden();
    }

    public function test_comando_demo_guarda_un_pdf_de_prueba_sin_tocar_la_base(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        UnidadPrincipal::factory()->count(9)->for($unidad->agrupacion)->create();
        $ruta = "reportes/{$proyecto->getKey()}/gastos-comunes/mensual/2026-10.pdf";

        $this->artisan("reportes:demo-pagos-gastos-comunes {$proyecto->getKey()} 2026-10")->assertSuccessful();

        Storage::disk('reportes')->assertExists($ruta);
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('reportes')->get($ruta));
        $this->assertSame(0, PagoGastoComun::query()->count());
        $this->assertSame(0, BoletaGastoComun::query()->count());

        // Sin --force no reemplaza; con --force sí.
        Storage::disk('reportes')->put($ruta, 'ANTERIOR');
        $this->artisan("reportes:demo-pagos-gastos-comunes {$proyecto->getKey()} 2026-10")->assertFailed();
        $this->assertSame('ANTERIOR', Storage::disk('reportes')->get($ruta));
        $this->artisan("reportes:demo-pagos-gastos-comunes {$proyecto->getKey()} 2026-10 --force")->assertSuccessful();
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('reportes')->get($ruta));
    }

    public function test_comando_demo_no_corre_en_produccion(): void
    {
        [$proyecto] = $this->estructura();
        $this->app['env'] = 'production';

        $this->artisan("reportes:demo-pagos-gastos-comunes {$proyecto->getKey()} 2026-10")->assertFailed();
        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    private function ahora(string $local): void
    {
        Carbon::setTestNow(Carbon::parse($local, self::ZONA));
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

    private function pago(Proyecto $proyecto, UnidadPrincipal $unidad, string $pagadoEnLocal): void
    {
        $periodo = PeriodoGastoComun::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'periodo' => '2026-12',
            'total_gastos_ordinarios' => 10000,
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
            'buy_order' => 'GC-AUTO-1',
            'session_id' => 'SESSION-AUTO-1',
            'monto' => 10000,
            'monto_multas' => 0,
            'estado' => 'aprobado',
            'pagado_en' => Carbon::parse($pagadoEnLocal, self::ZONA)->utc(),
        ]);
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
