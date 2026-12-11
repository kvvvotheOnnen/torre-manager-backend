<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BoletaGastoComun;
use App\Models\PagoGastoComun;
use App\Models\PeriodoGastoComun;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

class HistorialGastoComunUnidadTest extends TestCase
{
    use RefreshDatabase;

    private const ZONA = 'America/Santiago';

    private int $secuencia = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('reportes');
        Carbon::setTestNow(Carbon::parse('2026-12-15 12:00', self::ZONA));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_genera_el_pdf_de_los_ultimos_doce_meses_sin_guardarlo(): void
    {
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->escenario($proyecto, $unidad);

        Sanctum::actingAs($admin);

        $respuesta = $this->get($this->ruta($unidad), $this->cabecera($proyecto))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringContainsString(
            'historial-gasto-comun-unidad-'.$unidad->getKey().'-2026-01-a-2026-12.pdf',
            (string) $respuesta->headers->get('Content-Disposition'),
        );

        $texto = $this->texto((string) $respuesta->getContent());

        $this->assertStringContainsString('Historial de gasto común por unidad', $texto);
        $this->assertStringContainsString('Torre A - 101', $texto);
        $this->assertStringContainsString('De Enero 2026 a Diciembre 2026', $texto);
        $this->assertStringContainsString('Octubre 2026', $texto);
        $this->assertStringContainsString('Noviembre 2026', $texto);
        $this->assertStringContainsString('$153.000', $texto); // emitido
        $this->assertStringContainsString('$50.000', $texto); // pagado
        $this->assertStringContainsString('$103.000', $texto); // deuda actual
        $this->assertStringContainsString('Débito', $texto);
        $this->assertStringContainsString('05/10/2026', $texto);
        $this->assertStringNotContainsString('Enero 2025', $texto);
        // El periodo en borrador no se informa.
        $this->assertStringNotContainsString('Septiembre 2026', $texto);
        // Ni la boleta de otra unidad.
        $this->assertStringNotContainsString('$77.000', $texto);

        Storage::disk('reportes')->assertDirectoryEmpty('/');
    }

    public function test_respeta_el_rango_pedido_hasta_tres_anios(): void
    {
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->escenario($proyecto, $unidad);

        Sanctum::actingAs($admin);

        $texto = $this->texto((string) $this->get(
            $this->ruta($unidad, '2024-01', '2025-06'),
            $this->cabecera($proyecto),
        )->assertOk()->getContent());

        $this->assertStringContainsString('Enero 2025', $texto);
        $this->assertStringNotContainsString('Octubre 2026', $texto);
    }

    public function test_rechaza_rangos_invalidos(): void
    {
        [$proyecto, $unidad, $admin] = $this->estructura();
        Sanctum::actingAs($admin);

        $casos = [
            ['2023-12', '2026-12', 'El historial abarca como máximo los últimos 36 meses.'],
            ['2026-06', '2026-01', 'El mes de inicio no puede ser posterior al mes de término.'],
            ['2026-13', '2026-12', 'El mes 2026-13 debe tener formato AAAA-MM.'],
            ['2026-10', '2027-01', 'El mes 2027-01 aún no comienza.'],
        ];

        foreach ($casos as [$desde, $hasta, $mensaje]) {
            $this->getJson($this->ruta($unidad, $desde, $hasta), $this->cabecera($proyecto))
                ->assertStatus(422)
                ->assertJsonPath('message', $mensaje);
        }
    }

    public function test_unidad_de_otro_proyecto_no_existe(): void
    {
        [$proyecto, , $admin] = $this->estructura();
        [, $ajena] = $this->estructura('Otro');

        Sanctum::actingAs($admin);

        $this->getJson($this->ruta($ajena), $this->cabecera($proyecto))->assertNotFound();
    }

    public function test_solo_el_administrador_puede_generarlo(): void
    {
        [$proyecto, $unidad] = $this->estructura();

        foreach (['conserje', 'residente'] as $rol) {
            $usuario = User::factory()->create(['rol' => $rol, 'proyecto_id' => $proyecto->getKey()]);
            $usuario->proyectos()->attach($proyecto, ['rol' => $rol, 'estado' => 'activo']);

            Sanctum::actingAs($usuario);

            $this->getJson($this->ruta($unidad), $this->cabecera($proyecto))->assertForbidden();
        }
    }

    public function test_modulo_de_gastos_comunes_deshabilitado(): void
    {
        [$proyecto, $unidad, $admin] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['gastos_comunes']]);

        Sanctum::actingAs($admin);

        $this->getJson($this->ruta($unidad), $this->cabecera($proyecto))->assertForbidden();
    }

    public function test_lista_las_unidades_del_proyecto_para_elegir(): void
    {
        [$proyecto, $unidad, $admin] = $this->estructura();

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/reportes/gastos-comunes/unidades', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('unidades.0.id', (string) $unidad->getKey());
    }

    /** @return array{0: Proyecto, 1: UnidadPrincipal, 2: User} */
    private function estructura(string $nombre = 'Proyecto'): array
    {
        $proyecto = Proyecto::factory()->create(['nombre' => $nombre, 'estado' => 'completo']);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidad = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => '101']);

        $admin = User::factory()->administrador()->create(['proyecto_id' => $proyecto->getKey()]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return [$proyecto, $unidad, $admin];
    }

    private function escenario(Proyecto $proyecto, UnidadPrincipal $unidad): void
    {
        $this->boleta($proyecto, $unidad, '2025-01', 40000, 0, 40000, 'pagada');
        $this->boleta($proyecto, $unidad, '2026-09', 99000, 0, 99000, 'pendiente', 'borrador');
        $pagada = $this->boleta($proyecto, $unidad, '2026-10', 50000, 0, 50000, 'pagada');
        $this->pago($pagada, 50000, '2026-10-05 10:30');
        $this->boleta($proyecto, $unidad, '2026-11', 52000, 0, 52000, 'pendiente', multas: 2000);
        $this->boleta($proyecto, $unidad, '2026-12', 51000, 52000, 103000, 'pendiente', interes: 1000);

        $vecina = UnidadPrincipal::factory()->for($unidad->agrupacion)->create(['identificador' => '102']);
        $this->boleta($proyecto, $vecina, '2026-11', 77000, 0, 77000, 'pendiente');
    }

    private function boleta(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        string $periodo,
        int $totalMes,
        int $saldoAnterior,
        int $totalAPagar,
        string $estado,
        string $estadoPeriodo = 'generado',
        int $multas = 0,
        int $interes = 0,
    ): BoletaGastoComun {
        $modelo = PeriodoGastoComun::query()->firstOrCreate(
            ['proyecto_id' => $proyecto->getKey(), 'periodo' => $periodo],
            [
                'total_gastos_ordinarios' => 100000,
                'total_gastos_extraordinarios' => 0,
                'tasa_fondo_reserva' => 0,
                'tasa_interes_mora' => 0,
                'tarifa_m3_agua_caliente' => 0,
                'estado' => $estadoPeriodo,
            ],
        );

        return BoletaGastoComun::query()->create([
            'periodo_id' => $modelo->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'cobro_ordinario' => $totalMes - $multas - $interes,
            'monto_multas' => $multas,
            'interes_mora' => $interes,
            'saldo_anterior' => $saldoAnterior,
            'total_mes' => $totalMes,
            'total_a_pagar' => $totalAPagar,
            'estado' => $estado,
        ]);
    }

    private function pago(BoletaGastoComun $boleta, int $monto, string $pagadoEnLocal): void
    {
        $this->secuencia++;

        PagoGastoComun::query()->create([
            'boleta_id' => $boleta->getKey(),
            'proyecto_id' => $boleta->periodo->proyecto_id,
            'unidad_principal_id' => $boleta->unidad_principal_id,
            'buy_order' => 'GC-HIST-'.$this->secuencia,
            'session_id' => 'SESSION-HIST-'.$this->secuencia,
            'monto' => $monto,
            'monto_multas' => 0,
            'estado' => 'aprobado',
            'payment_type_code' => 'VD',
            'pagado_en' => Carbon::parse($pagadoEnLocal, self::ZONA)->utc(),
        ]);
    }

    private function ruta(UnidadPrincipal $unidad, ?string $desde = null, ?string $hasta = null): string
    {
        $query = http_build_query(array_filter(['desde' => $desde, 'hasta' => $hasta]));

        return '/api/admin/reportes/gastos-comunes/unidades/'.$unidad->getKey().'/historial-pdf'
            .($query !== '' ? '?'.$query : '');
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }

    private function texto(string $pdf): string
    {
        return (string) preg_replace('/\s+/u', ' ', (new Parser)->parseContent($pdf)->getText());
    }
}
