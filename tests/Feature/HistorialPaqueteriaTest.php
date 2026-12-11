<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\Paquete;
use App\Models\Proyecto;
use App\Models\UnidadPrincipal;
use App\Models\User;
use Carbon\Carbon;
use Features\Reportes\Domain\Entities\PeriodoPagos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

/**
 * Historial de paquetería: PDF diarios y mensuales guardados, recuperación de
 * períodos terminados y vista previa parcial del día en curso.
 */
class HistorialPaqueteriaTest extends TestCase
{
    use RefreshDatabase;

    private const ZONA = 'America/Santiago';

    private const BASE = '/api/admin/paqueteria/historial';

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

    public function test_mes_calendario_cubre_del_dia_1_al_ultimo_dia(): void
    {
        $periodo = PeriodoPagos::mesCalendario('2027-02', self::ZONA);

        $this->assertSame('2027-02-01 00:00', $periodo->inicio()->format('Y-m-d H:i'));
        $this->assertSame('2027-03-01 00:00', $periodo->fin()->format('Y-m-d H:i'));
        $this->assertSame('2027-02-28', $periodo->ultimoDia()->format('Y-m-d'));
    }

    public function test_comando_guarda_el_diario_de_ayer_con_sus_movimientos(): void
    {
        $this->ahora('2026-12-10 00:30');
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->paquete($proyecto, $unidad, $admin, 'Caja de ayer', '2026-12-09 10:15', '2026-12-09 18:40');
        $this->paquete($proyecto, $unidad, $admin, 'Sobre de hoy', '2026-12-10 00:05');

        $this->artisan('reportes:generar-historial-paqueteria')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/paqueteria";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2026-12-09.pdf");
        $this->assertSame([], Storage::disk('reportes')->files("{$carpeta}/mensual"));

        $texto = $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/diario/2026-12-09.pdf"));
        $this->assertStringContainsString('Historial de paquetería', $texto);
        $this->assertStringContainsString('Caja de ayer', $texto);
        $this->assertStringContainsString('Ingreso', $texto);
        $this->assertStringContainsString('Retiro', $texto);
        foreach (['Gráficos', 'Ingresos vs. retiros', 'Movimientos por franja horaria', 'Unidades con más paquetes recibidos', '10-12', '18-20'] as $grafico) {
            $this->assertStringContainsString($grafico, $texto);
        }
        $this->assertStringNotContainsString('Sobre de hoy', $texto);
    }

    public function test_el_dia_1_guarda_tambien_el_mes_anterior(): void
    {
        $this->ahora('2027-01-01 00:30');
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->paquete($proyecto, $unidad, $admin, 'Caja de diciembre', '2026-12-05 12:00');

        $this->artisan('reportes:generar-historial-paqueteria')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/paqueteria";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2026-12-31.pdf");
        Storage::disk('reportes')->assertExists("{$carpeta}/mensual/2026-12.pdf");
        $this->assertStringContainsString(
            'Caja de diciembre',
            $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf")),
        );
    }

    public function test_no_regenera_un_reporte_existente_salvo_con_force(): void
    {
        $this->ahora('2026-12-10 00:30');
        [$proyecto] = $this->estructura();
        $ruta = "reportes/{$proyecto->getKey()}/paqueteria/diario/2026-12-09.pdf";
        Storage::disk('reportes')->put($ruta, 'ORIGINAL');

        $this->artisan('reportes:generar-historial-paqueteria --tipo=diario')->assertSuccessful();
        $this->assertSame('ORIGINAL', Storage::disk('reportes')->get($ruta));

        $this->artisan('reportes:generar-historial-paqueteria --tipo=diario --force')->assertSuccessful();
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('reportes')->get($ruta));
    }

    public function test_omite_proyectos_con_paqueteria_deshabilitada_y_tipo_invalido_falla(): void
    {
        $this->ahora('2026-12-10 00:30');
        [$proyecto] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['paqueteria']]);

        $this->artisan('reportes:generar-historial-paqueteria')->assertSuccessful();
        $this->assertSame([], Storage::disk('reportes')->allFiles());

        $this->artisan('reportes:generar-historial-paqueteria --tipo=semanal')->assertFailed();
    }

    public function test_vista_previa_entrega_un_pdf_de_hoy_sin_guardarlo(): void
    {
        $this->ahora('2026-12-10 15:00');
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->paquete($proyecto, $unidad, $admin, 'Caja de hoy', '2026-12-10 09:30');
        $this->paquete($proyecto, $unidad, $admin, 'Caja de ayer', '2026-12-09 09:30');

        Sanctum::actingAs($admin);
        $respuesta = $this->get(self::BASE.'/vista-previa', $this->cabecera($proyecto))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Reporte-Parcial', '1');

        $this->assertStringContainsString(
            'historial_paqueteria_parcial_2026-12-10.pdf',
            (string) $respuesta->headers->get('Content-Disposition'),
        );
        $pdf = (string) $respuesta->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);

        $texto = $this->texto($pdf);
        $this->assertStringContainsString('Caja de hoy', $texto);
        $this->assertStringContainsString('Vista previa parcial', $texto);
        $this->assertStringNotContainsString('Caja de ayer', $texto);
        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_recupera_un_dia_pasado_y_lo_lista_y_descarga(): void
    {
        $this->ahora('2026-12-10 15:00');
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->paquete($proyecto, $unidad, $admin, 'Caja antigua', '2026-12-01 11:00');
        Sanctum::actingAs($admin);

        $this->postJson(self::BASE.'/diario/2026-12-01/recuperar', [], $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('reporte.tipo', 'diario')
            ->assertJsonPath('reporte.clave', '2026-12-01');

        $this->getJson(self::BASE.'?tipo=diario', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(1, 'reportes')
            ->assertJsonPath('reportes.0.clave', '2026-12-01');
        $this->getJson(self::BASE.'?tipo=mensual', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(0, 'reportes');

        $descarga = $this->get(self::BASE.'/diario/2026-12-01/descargar', $this->cabecera($proyecto))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Caja antigua', $this->texto((string) $descarga->getContent()));
    }

    public function test_recuperar_rechaza_hoy_el_mes_en_curso_y_el_futuro(): void
    {
        $this->ahora('2026-12-10 15:00');
        [$proyecto, , $admin] = $this->estructura();
        Sanctum::actingAs($admin);

        foreach (['diario/2026-12-10', 'diario/2026-12-11', 'mensual/2026-12', 'mensual/2027-01', 'mensual/2026-11-05'] as $ruta) {
            $this->postJson(self::BASE."/{$ruta}/recuperar", [], $this->cabecera($proyecto))
                ->assertStatus(422);
        }

        $this->postJson(self::BASE.'/mensual/2026-11/recuperar', [], $this->cabecera($proyecto))
            ->assertOk();
        $this->assertSame(
            ["reportes/{$proyecto->getKey()}/paqueteria/mensual/2026-11.pdf"],
            Storage::disk('reportes')->allFiles(),
        );
    }

    public function test_descargar_inexistente_devuelve_404(): void
    {
        [$proyecto, , $admin] = $this->estructura();
        Sanctum::actingAs($admin);

        $this->getJson(self::BASE.'/diario/2026-12-01/descargar', $this->cabecera($proyecto))
            ->assertNotFound();
    }

    public function test_aisla_los_reportes_por_proyecto(): void
    {
        $this->ahora('2026-12-10 15:00');
        [$proyecto, , $admin] = $this->estructura();
        [$otro] = $this->estructura();
        Storage::disk('reportes')->put("reportes/{$otro->getKey()}/paqueteria/diario/2026-12-01.pdf", '%PDF-otro');

        Sanctum::actingAs($admin);
        $this->getJson(self::BASE, $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(0, 'reportes');
        $this->getJson(self::BASE.'/diario/2026-12-01/descargar', $this->cabecera($proyecto))
            ->assertNotFound();
    }

    public function test_conserje_accede_y_residente_propietario_o_modulo_deshabilitado_no(): void
    {
        [$proyecto, , $admin] = $this->estructura();

        $conserje = $this->miembro($proyecto, 'conserje');
        Sanctum::actingAs($conserje);
        $this->getJson(self::BASE, $this->cabecera($proyecto))->assertOk();

        foreach (['residente', 'propietario'] as $rol) {
            Sanctum::actingAs($this->miembro($proyecto, $rol));
            $this->getJson(self::BASE, $this->cabecera($proyecto))->assertForbidden();
            $this->get(self::BASE.'/vista-previa', $this->cabecera($proyecto))->assertForbidden();
        }

        $proyecto->update(['modulos_deshabilitados' => ['paqueteria']]);
        Sanctum::actingAs($admin);
        $this->getJson(self::BASE, $this->cabecera($proyecto))->assertForbidden();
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

    private function miembro(Proyecto $proyecto, string $rol): User
    {
        $usuario = User::factory()->create(['rol' => $rol, 'proyecto_id' => $proyecto->getKey()]);
        $usuario->proyectos()->attach($proyecto, ['rol' => $rol, 'estado' => 'activo']);

        return $usuario;
    }

    private function paquete(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        User $registro,
        string $descripcion,
        string $recibidoLocal,
        ?string $retiradoLocal = null,
    ): void {
        Paquete::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'descripcion' => $descripcion,
            'remitente' => 'Courier',
            'fecha_recepcion' => Carbon::parse($recibidoLocal, self::ZONA)->utc(),
            'estado' => $retiradoLocal === null ? 'pendiente' : 'retirado',
            'fecha_retiro' => $retiradoLocal === null ? null : Carbon::parse($retiradoLocal, self::ZONA)->utc(),
            'retirado_por_nombre' => $retiradoLocal === null ? null : 'Vecino Demo',
            'registrado_por' => $registro->getKey(),
        ]);
    }

    private function texto(string $pdf): string
    {
        // Las celdas angostas parten el texto en varias líneas.
        return (string) preg_replace('/\s+/u', ' ', (new Parser)->parseContent($pdf)->getText());
    }

    /** @return array<string, string> */
    private function cabecera(Proyecto $proyecto): array
    {
        return ['X-Proyecto-Id' => (string) $proyecto->getKey()];
    }
}
