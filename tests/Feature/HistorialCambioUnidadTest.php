<?php

namespace Tests\Feature;

use App\Models\HistorialCambioUnidadResidente;
use App\Models\Proyecto;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

/**
 * Historial de cambios de unidad: PDF diarios y mensuales con gráficos,
 * recuperación de períodos terminados y vista previa del día.
 */
class HistorialCambioUnidadTest extends TestCase
{
    use RefreshDatabase;

    private const ZONA = 'America/Santiago';

    private const BASE = '/api/admin/cambio-unidad/historial-pdf';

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

    public function test_comando_guarda_el_diario_de_ayer_con_cambios_liberaciones_y_anexos(): void
    {
        [$proyecto, $admin] = $this->estructura();
        $this->mover($proyecto, $admin, 'Ana Pérez', ['Torre A', '101'], ['Torre B', '205'], '2026-12-09 09:15', reservas: 2, paquetes: 1);
        $this->liberar($proyecto, $admin, ['Torre A', '302'], ['Luis Soto', 'Marta Díaz'], '2026-12-09 15:30');
        $this->anexar($proyecto, $admin, 'Pedro Rojas', ['Torre A', '410'], '2026-12-09 18:05');
        $this->anexar($proyecto, $admin, 'Registro de hoy', ['Torre C', '999'], '2026-12-10 00:10');

        $this->ahora('2026-12-10 00:50');
        $this->artisan('reportes:generar-historial-cambio-unidad')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/cambio_unidad";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2026-12-09.pdf");
        $this->assertSame([], Storage::disk('reportes')->files("{$carpeta}/mensual"));

        $texto = $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/diario/2026-12-09.pdf"));
        foreach ([
            'Historial de cambios de unidad', 'Cambio de unidad', 'Liberación', 'Anexo',
            'Ana Pérez', 'Torre A · 101', 'Torre B · 205', 'Reasignó 2 reservas y 1 paquete',
            'Luis Soto, Marta Díaz', '2 ocupantes liberados', 'Pedro Rojas', 'Como residente',
            'Gráficos', 'Entradas vs. salidas de ocupantes', 'Movimientos por tipo',
            'Movimientos por franja horaria', 'Agrupaciones con más cambios',
            // Entradas: cambio + anexo = 2 (40%); salidas: cambio + 2 liberados = 3 (60%).
            'Entradas: 2 (40%)', 'Salidas: 3 (60%)',
        ] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
        $this->assertStringNotContainsString('Registro de hoy', $texto);
        // El PDF no expone RUT.
        $this->assertStringNotContainsString('11.111.111-1', $texto);
        $this->assertStringNotContainsString('22.222.222-2', $texto);
    }

    public function test_el_dia_1_guarda_el_mes_anterior_y_no_regenera_sin_force(): void
    {
        [$proyecto, $admin] = $this->estructura();
        $this->anexar($proyecto, $admin, 'Residente de diciembre', ['Torre A', '101'], '2026-12-15 12:00');

        $this->ahora('2027-01-01 00:50');
        $this->artisan('reportes:generar-historial-cambio-unidad')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/cambio_unidad";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2026-12-31.pdf");
        Storage::disk('reportes')->assertExists("{$carpeta}/mensual/2026-12.pdf");

        $mensual = $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf"));
        $this->assertStringContainsString('Residente de diciembre', $mensual);
        $this->assertStringContainsString('Movimientos por día', $mensual);
        $this->assertStringContainsString('Sin datos', $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/diario/2026-12-31.pdf")));

        Storage::disk('reportes')->put("{$carpeta}/mensual/2026-12.pdf", 'ORIGINAL');
        $this->artisan('reportes:generar-historial-cambio-unidad --tipo=mensual')->assertSuccessful();
        $this->assertSame('ORIGINAL', Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf"));
        $this->artisan('reportes:generar-historial-cambio-unidad --tipo=mensual --force')->assertSuccessful();
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf"));
    }

    public function test_omite_proyectos_con_el_modulo_deshabilitado(): void
    {
        [$proyecto] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['cambio_unidad_residente']]);

        $this->ahora('2026-12-10 00:50');
        $this->artisan('reportes:generar-historial-cambio-unidad')->assertSuccessful();

        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_tolera_datos_incompletos(): void
    {
        [$proyecto, $admin] = $this->estructura();
        $this->ahora('2026-12-09 10:00');
        HistorialCambioUnidadResidente::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $admin->getKey(),
            'tipo' => 'mover',
            'resumen' => 'Registro antiguo',
            'datos' => null,
        ]);

        $this->ahora('2026-12-10 10:00');
        $this->artisan('reportes:generar-historial-cambio-unidad --tipo=diario --fecha=2026-12-09')->assertSuccessful();

        $texto = $this->texto((string) Storage::disk('reportes')->get("reportes/{$proyecto->getKey()}/cambio_unidad/diario/2026-12-09.pdf"));
        $this->assertStringContainsString('Unidad sin identificar', $texto);
    }

    public function test_vista_previa_entrega_un_pdf_de_hoy_sin_guardarlo(): void
    {
        [$proyecto, $admin] = $this->estructura();
        $this->anexar($proyecto, $admin, 'Anexo de ayer', ['Torre A', '101'], '2026-12-09 09:00');
        $this->anexar($proyecto, $admin, 'Anexo de hoy', ['Torre A', '102'], '2026-12-10 09:30');

        $this->ahora('2026-12-10 15:00');
        Sanctum::actingAs($admin);
        $respuesta = $this->get(self::BASE.'/vista-previa', $this->cabecera($proyecto))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Reporte-Parcial', '1');

        $this->assertStringContainsString(
            'historial_cambio_unidad_parcial_2026-12-10.pdf',
            (string) $respuesta->headers->get('Content-Disposition'),
        );
        $texto = $this->texto((string) $respuesta->getContent());
        $this->assertStringContainsString('Vista previa parcial', $texto);
        $this->assertStringContainsString('Anexo de hoy', $texto);
        $this->assertStringNotContainsString('Anexo de ayer', $texto);
        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_recupera_lista_y_descarga_un_dia_pasado(): void
    {
        [$proyecto, $admin] = $this->estructura();
        $this->anexar($proyecto, $admin, 'Anexo antiguo', ['Torre A', '101'], '2026-12-01 11:00');

        $this->ahora('2026-12-10 15:00');
        Sanctum::actingAs($admin);
        $this->postJson(self::BASE.'/diario/2026-12-01/recuperar', [], $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonPath('reporte.tipo', 'diario')
            ->assertJsonPath('reporte.clave', '2026-12-01');

        $this->getJson(self::BASE.'?tipo=diario', $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(1, 'reportes');

        $descarga = $this->get(self::BASE.'/diario/2026-12-01/descargar', $this->cabecera($proyecto))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Anexo antiguo', $this->texto((string) $descarga->getContent()));
    }

    public function test_recuperar_rechaza_hoy_el_mes_en_curso_y_el_futuro_y_descargar_inexistente_da_404(): void
    {
        [$proyecto, $admin] = $this->estructura();
        $this->ahora('2026-12-10 15:00');
        Sanctum::actingAs($admin);

        foreach (['diario/2026-12-10', 'diario/2026-12-11', 'mensual/2026-12', 'mensual/2027-01'] as $ruta) {
            $this->postJson(self::BASE."/{$ruta}/recuperar", [], $this->cabecera($proyecto))
                ->assertStatus(422);
        }

        $this->getJson(self::BASE.'/mensual/2026-11/descargar', $this->cabecera($proyecto))
            ->assertNotFound();
    }

    public function test_aisla_los_reportes_por_proyecto(): void
    {
        [$proyecto, $admin] = $this->estructura();
        [$otro] = $this->estructura();
        Storage::disk('reportes')->put("reportes/{$otro->getKey()}/cambio_unidad/diario/2026-12-01.pdf", '%PDF-otro');

        Sanctum::actingAs($admin);
        $this->getJson(self::BASE, $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(0, 'reportes');
        $this->getJson(self::BASE.'/diario/2026-12-01/descargar', $this->cabecera($proyecto))
            ->assertNotFound();
    }

    public function test_solo_el_administrador_accede_y_no_con_el_modulo_deshabilitado(): void
    {
        [$proyecto, $admin] = $this->estructura();

        Sanctum::actingAs($admin);
        $this->getJson(self::BASE, $this->cabecera($proyecto))->assertOk();

        foreach (['conserje', 'residente', 'propietario'] as $rol) {
            Sanctum::actingAs($this->miembro($proyecto, $rol));
            $this->getJson(self::BASE, $this->cabecera($proyecto))->assertForbidden();
            $this->get(self::BASE.'/vista-previa', $this->cabecera($proyecto))->assertForbidden();
        }

        $proyecto->update(['modulos_deshabilitados' => ['cambio_unidad_residente']]);
        Sanctum::actingAs($admin);
        $this->getJson(self::BASE, $this->cabecera($proyecto))->assertForbidden();
    }

    private function ahora(string $local): void
    {
        Carbon::setTestNow(Carbon::parse($local, self::ZONA));
    }

    /** @return array{0: Proyecto, 1: User} */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create(['estado' => 'completo']);
        $admin = User::factory()->administrador()->create(['proyecto_id' => $proyecto->getKey()]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return [$proyecto, $admin];
    }

    private function miembro(Proyecto $proyecto, string $rol): User
    {
        $usuario = User::factory()->create(['rol' => $rol, 'proyecto_id' => $proyecto->getKey()]);
        $usuario->proyectos()->attach($proyecto, ['rol' => $rol, 'estado' => 'activo']);

        return $usuario;
    }

    /**
     * @param  array{0: string, 1: string}  $origen
     * @param  array{0: string, 1: string}  $destino
     */
    private function mover(Proyecto $proyecto, User $gestor, string $nombre, array $origen, array $destino, string $local, int $reservas = 0, int $paquetes = 0): void
    {
        $this->registrar($proyecto, $gestor, 'mover', $local, [
            'residente' => ['usuario_id' => 1, 'nombre' => $nombre, 'rut' => '11.111.111-1', 'tipo_vinculo' => 'residente'],
            'origen' => ['unidad_principal_id' => 1, 'agrupacion' => $origen[0], 'identificador' => $origen[1]],
            'destino' => ['unidad_principal_id' => 2, 'agrupacion' => $destino[0], 'identificador' => $destino[1]],
            'reasignaciones' => [
                'reservas' => ['cantidad' => $reservas, 'ids' => []],
                'paquetes' => ['cantidad' => $paquetes, 'ids' => []],
            ],
        ]);
    }

    /**
     * @param  array{0: string, 1: string}  $unidad
     * @param  string[]  $ocupantes
     */
    private function liberar(Proyecto $proyecto, User $gestor, array $unidad, array $ocupantes, string $local): void
    {
        $this->registrar($proyecto, $gestor, 'liberar', $local, [
            'unidad' => ['unidad_principal_id' => 3, 'agrupacion' => $unidad[0], 'identificador' => $unidad[1]],
            'ocupantes' => array_map(static fn (string $nombre): array => ['nombre' => $nombre, 'rut' => '22.222.222-2', 'tipo_vinculo' => 'arrendatario'], $ocupantes),
        ]);
    }

    /** @param  array{0: string, 1: string}  $unidad */
    private function anexar(Proyecto $proyecto, User $gestor, string $nombre, array $unidad, string $local): void
    {
        $this->registrar($proyecto, $gestor, 'anexar', $local, [
            'residente' => ['usuario_id' => 4, 'nombre' => $nombre, 'rut' => '33.333.333-3', 'tipo_vinculo' => 'residente'],
            'unidad' => ['unidad_principal_id' => 4, 'agrupacion' => $unidad[0], 'identificador' => $unidad[1]],
        ]);
    }

    /** @param  array<string, mixed>  $datos */
    private function registrar(Proyecto $proyecto, User $gestor, string $tipo, string $local, array $datos): void
    {
        $this->ahora($local);

        HistorialCambioUnidadResidente::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $gestor->getKey(),
            'tipo' => $tipo,
            'resumen' => 'Cambio registrado',
            'datos' => $datos,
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
