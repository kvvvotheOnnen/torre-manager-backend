<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\BloqueoReserva;
use App\Models\InstalacionExtra;
use App\Models\PagoReserva;
use App\Models\Proyecto;
use App\Models\Reserva;
use App\Models\UnidadPrincipal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

/**
 * Historial del quincho: PDF diarios y mensuales de los movimientos de
 * reservas, recuperación de períodos terminados y vista previa del día.
 */
class HistorialQuinchoTest extends TestCase
{
    use RefreshDatabase;

    private const ZONA = 'America/Santiago';

    private const BASE = '/api/admin/reservas/historial-pdf';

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

    public function test_comando_guarda_el_diario_de_ayer_con_cada_tipo_de_movimiento(): void
    {
        [$proyecto, $unidad, $admin, $quincho] = $this->estructura();

        $aprobada = $this->reserva($proyecto, $unidad, $quincho, '2026-12-20', 'Asado de fin de año', '2026-12-09 09:00');
        $this->ahora('2026-12-09 11:00');
        $aprobada->update(['estado' => 'aprobada', 'decidido_por' => $admin->getKey(), 'decidido_en' => now(), 'monto' => 25000]);
        $this->pago($proyecto, $aprobada, $admin, '2026-12-09 12:00', 25000);

        $rechazada = $this->reserva($proyecto, $unidad, $quincho, '2026-12-21', 'Cumpleaños', '2026-12-09 13:00');
        $this->ahora('2026-12-09 14:00');
        $rechazada->update(['estado' => 'rechazada', 'motivo_rechazo' => 'Mantención programada', 'decidido_por' => $admin->getKey(), 'decidido_en' => now()]);

        $this->ahora('2026-12-09 15:00');
        $bloqueo = BloqueoReserva::query()->create([
            'proyecto_id' => $proyecto->getKey(),
            'instalacion_extra_id' => $quincho->getKey(),
            'fecha' => '2026-12-24',
            'motivo' => 'Limpieza profunda',
            'activo' => true,
            'creado_por' => $admin->getKey(),
        ]);
        $this->ahora('2026-12-09 16:00');
        $bloqueo->update(['activo' => false, 'desbloqueado_por' => $admin->getKey(), 'desbloqueado_en' => now()]);

        $this->reserva($proyecto, $unidad, $quincho, '2026-12-22', 'Reserva de hoy', '2026-12-10 00:05');

        $this->ahora('2026-12-10 00:40');
        $this->artisan('reportes:generar-historial-quincho')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/quincho";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2026-12-09.pdf");
        $this->assertSame([], Storage::disk('reportes')->files("{$carpeta}/mensual"));

        $texto = $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/diario/2026-12-09.pdf"));
        foreach (['Gráficos', 'Solicitudes aprobadas vs. rechazadas', 'Movimientos por franja horaria', 'Solicitudes por espacio', 'Historial del quincho', 'Solicitud', 'Aprobación', 'Rechazo', 'Mantención programada', 'Pago', '$25.000', 'Bloqueo', 'Desbloqueo', 'Limpieza profunda', 'Quincho'] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
        $this->assertStringNotContainsString('22/12/2026', $texto);
    }

    public function test_una_reserva_aparece_el_dia_que_se_pidio_y_el_dia_que_se_decidio(): void
    {
        [$proyecto, $unidad, $admin, $quincho] = $this->estructura();
        $reserva = $this->reserva($proyecto, $unidad, $quincho, '2026-12-20', 'Asado', '2026-12-08 10:00');
        $this->ahora('2026-12-09 10:00');
        $reserva->update(['estado' => 'aprobada', 'decidido_por' => $admin->getKey(), 'decidido_en' => now()]);

        $this->ahora('2026-12-10 10:00');
        $this->artisan('reportes:generar-historial-quincho --tipo=diario --fecha=2026-12-08')->assertSuccessful();
        $this->artisan('reportes:generar-historial-quincho --tipo=diario --fecha=2026-12-09')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/quincho/diario";
        $dia8 = $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/2026-12-08.pdf"));
        $dia9 = $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/2026-12-09.pdf"));

        $this->assertStringContainsString('Solicitud', $dia8);
        $this->assertStringNotContainsString('Aprobación', $dia8);
        $this->assertStringContainsString('Aprobación', $dia9);
    }

    public function test_el_dia_1_guarda_tambien_el_mes_anterior_y_no_regenera_sin_force(): void
    {
        [$proyecto, $unidad, , $quincho] = $this->estructura();
        $this->reserva($proyecto, $unidad, $quincho, '2026-12-28', 'Reserva de diciembre', '2026-12-05 12:00');

        $this->ahora('2027-01-01 00:40');
        $this->artisan('reportes:generar-historial-quincho')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/quincho";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2026-12-31.pdf");
        Storage::disk('reportes')->assertExists("{$carpeta}/mensual/2026-12.pdf");
        $mensual = $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf"));
        $this->assertStringContainsString('28/12/2026', $mensual);
        $this->assertStringContainsString('Movimientos por día', $mensual);
        // El diario del 31 no tiene movimientos: los gráficos avisan sin romper el PDF.
        $this->assertStringContainsString('Sin datos', $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/diario/2026-12-31.pdf")));

        Storage::disk('reportes')->put("{$carpeta}/mensual/2026-12.pdf", 'ORIGINAL');
        $this->artisan('reportes:generar-historial-quincho --tipo=mensual')->assertSuccessful();
        $this->assertSame('ORIGINAL', Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf"));
        $this->artisan('reportes:generar-historial-quincho --tipo=mensual --force')->assertSuccessful();
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf"));
    }

    public function test_omite_proyectos_con_instalaciones_extra_deshabilitado(): void
    {
        [$proyecto] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['instalaciones_extra']]);

        $this->ahora('2026-12-10 00:40');
        $this->artisan('reportes:generar-historial-quincho')->assertSuccessful();

        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_vista_previa_entrega_un_pdf_de_hoy_sin_guardarlo(): void
    {
        [$proyecto, $unidad, $admin, $quincho] = $this->estructura();
        $this->reserva($proyecto, $unidad, $quincho, '2026-12-20', 'Ayer', '2026-12-09 09:00');
        $this->reserva($proyecto, $unidad, $quincho, '2026-12-23', 'Hoy', '2026-12-10 09:30');

        $this->ahora('2026-12-10 15:00');
        Sanctum::actingAs($admin);
        $respuesta = $this->get(self::BASE.'/vista-previa', $this->cabecera($proyecto))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Reporte-Parcial', '1');

        $this->assertStringContainsString(
            'historial_quincho_parcial_2026-12-10.pdf',
            (string) $respuesta->headers->get('Content-Disposition'),
        );
        $pdf = (string) $respuesta->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);

        $texto = $this->texto($pdf);
        $this->assertStringContainsString('Vista previa parcial', $texto);
        $this->assertStringContainsString('23/12/2026', $texto);
        $this->assertStringNotContainsString('20/12/2026', $texto);
        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_recupera_lista_y_descarga_un_dia_pasado(): void
    {
        [$proyecto, $unidad, $admin, $quincho] = $this->estructura();
        $this->reserva($proyecto, $unidad, $quincho, '2026-12-20', 'Antigua', '2026-12-01 11:00');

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
        $this->assertStringContainsString('20/12/2026', $this->texto((string) $descarga->getContent()));
    }

    public function test_recuperar_rechaza_hoy_el_mes_en_curso_y_el_futuro_y_descargar_inexistente_da_404(): void
    {
        [$proyecto, , $admin] = $this->estructura();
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
        [$proyecto, , $admin] = $this->estructura();
        [$otro] = $this->estructura();
        Storage::disk('reportes')->put("reportes/{$otro->getKey()}/quincho/diario/2026-12-01.pdf", '%PDF-otro');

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

        Sanctum::actingAs($this->miembro($proyecto, 'conserje'));
        $this->getJson(self::BASE, $this->cabecera($proyecto))->assertOk();

        foreach (['residente', 'propietario'] as $rol) {
            Sanctum::actingAs($this->miembro($proyecto, $rol));
            $this->getJson(self::BASE, $this->cabecera($proyecto))->assertForbidden();
            $this->get(self::BASE.'/vista-previa', $this->cabecera($proyecto))->assertForbidden();
        }

        $proyecto->update(['modulos_deshabilitados' => ['instalaciones_extra']]);
        Sanctum::actingAs($admin);
        $this->getJson(self::BASE, $this->cabecera($proyecto))->assertForbidden();
    }

    private function ahora(string $local): void
    {
        Carbon::setTestNow(Carbon::parse($local, self::ZONA));
    }

    /** @return array{0: Proyecto, 1: UnidadPrincipal, 2: User, 3: InstalacionExtra} */
    private function estructura(): array
    {
        $proyecto = Proyecto::factory()->create(['estado' => 'completo']);
        $agrupacion = Agrupacion::factory()->for($proyecto)->create(['nombre' => 'Torre A']);
        $unidad = UnidadPrincipal::factory()->for($agrupacion)->create(['identificador' => '101']);
        $quincho = InstalacionExtra::factory()->create(['proyecto_id' => $proyecto->getKey(), 'nombre' => 'Quincho']);

        $admin = User::factory()->administrador()->create(['proyecto_id' => $proyecto->getKey()]);
        $admin->proyectos()->attach($proyecto, ['rol' => 'administrador', 'estado' => 'activo']);

        return [$proyecto, $unidad, $admin, $quincho];
    }

    private function miembro(Proyecto $proyecto, string $rol): User
    {
        $usuario = User::factory()->create(['rol' => $rol, 'proyecto_id' => $proyecto->getKey()]);
        $usuario->proyectos()->attach($proyecto, ['rol' => $rol, 'estado' => 'activo']);

        return $usuario;
    }

    private function reserva(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        InstalacionExtra $espacio,
        string $fecha,
        string $motivo,
        string $creadaLocal,
    ): Reserva {
        $this->ahora($creadaLocal);

        return Reserva::factory()->create([
            'proyecto_id' => $proyecto->getKey(),
            'instalacion_extra_id' => $espacio->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'fecha' => $fecha,
            'motivo' => $motivo,
        ]);
    }

    private function pago(Proyecto $proyecto, Reserva $reserva, User $usuario, string $pagadoLocal, int $monto): void
    {
        $this->ahora($pagadoLocal);

        PagoReserva::query()->create([
            'reserva_id' => $reserva->getKey(),
            'proyecto_id' => $proyecto->getKey(),
            'usuario_id' => $usuario->getKey(),
            'buy_order' => 'RS-'.$reserva->getKey(),
            'session_id' => 'SESSION-'.$reserva->getKey(),
            'monto' => $monto,
            'estado' => 'aprobado',
            'pagado_en' => now(),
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
