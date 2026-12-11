<?php

namespace Tests\Feature;

use App\Models\Agrupacion;
use App\Models\Proyecto;
use App\Models\SolicitudResidente;
use App\Models\SolicitudResidenteMascota;
use App\Models\UnidadPrincipal;
use App\Models\User;
use Carbon\Carbon;
use Database\Factories\SolicitudResidenteFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

/**
 * Historial de solicitudes de residente: PDF diarios y mensuales con
 * gráficos, recuperación de períodos terminados y vista previa del día.
 */
class HistorialSolicitudesResidenteTest extends TestCase
{
    use RefreshDatabase;

    private const ZONA = 'America/Santiago';

    private const BASE = '/api/admin/solicitudes-residentes/historial-pdf';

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

    public function test_comando_guarda_el_diario_de_ayer_con_recepciones_y_decisiones(): void
    {
        [$proyecto, $unidad, $admin] = $this->estructura();

        $aprobada = $this->solicitud($proyecto, $unidad, 'Ana Pérez', '2026-12-09 08:00', 'propietario', 'autoregistro', personas: 3, mascotas: 1);
        $this->decidir($aprobada, $admin, 'aprobada', '2026-12-09 12:00');

        $rechazada = $this->solicitud($proyecto, $unidad, 'Luis Soto', '2026-12-08 10:00', 'arrendatario', 'conserje');
        $this->decidir($rechazada, $admin, 'rechazada', '2026-12-09 14:00', 'Documentación incompleta');

        $this->solicitud($proyecto, $unidad, 'Marta Díaz', '2026-12-09 19:30', 'arrendatario', 'autoregistro');
        $this->solicitud($proyecto, $unidad, 'Solicitud de hoy', '2026-12-10 00:10', 'residente', 'autoregistro');

        $this->ahora('2026-12-10 01:00');
        $this->artisan('reportes:generar-historial-solicitudes-residente')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/solicitudes_residente";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2026-12-09.pdf");
        $this->assertSame([], Storage::disk('reportes')->files("{$carpeta}/mensual"));

        $texto = $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/diario/2026-12-09.pdf"));
        foreach ([
            'Historial de solicitudes de residente', 'Solicitud recibida', 'Aprobación', 'Rechazo',
            'Ana Pérez (+2 personas, 1 mascota)', 'Torre A · 101', 'Propietario', 'Autorregistro', 'Conserje',
            'Documentación incompleta', 'Marta Díaz',
            'Gráficos', 'Solicitudes aprobadas vs. rechazadas', 'Solicitudes recibidas por tipo de vínculo',
            'Solicitudes recibidas por origen', 'Movimientos por franja horaria',
            'Aprobadas: 1 (50%)', 'Rechazadas: 1 (50%)',
            // Respuesta promedio: (4 h + 28 h) / 2 = 16 h.
            '16,0 h',
        ] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
        $this->assertStringNotContainsString('Solicitud de hoy', $texto);
        $this->assertStringNotContainsString('@', $texto);
        $this->assertDoesNotMatchRegularExpression('/\d{7,8}-[\dK]/', $texto);
    }

    public function test_cuenta_las_pendientes_al_cierre_del_periodo(): void
    {
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->solicitud($proyecto, $unidad, 'Pendiente vieja', '2026-12-01 10:00');
        $decidida = $this->solicitud($proyecto, $unidad, 'Decidida después', '2026-12-09 10:00');
        $this->decidir($decidida, $admin, 'aprobada', '2026-12-10 09:00');
        $cerrada = $this->solicitud($proyecto, $unidad, 'Decidida antes', '2026-12-02 10:00');
        $this->decidir($cerrada, $admin, 'aprobada', '2026-12-03 10:00');
        $this->solicitud($proyecto, $unidad, 'Posterior', '2026-12-10 08:00');

        $this->ahora('2026-12-10 12:00');
        $this->artisan('reportes:generar-historial-solicitudes-residente --tipo=diario --fecha=2026-12-09')->assertSuccessful();

        $texto = $this->texto((string) Storage::disk('reportes')->get("reportes/{$proyecto->getKey()}/solicitudes_residente/diario/2026-12-09.pdf"));
        $this->assertMatchesRegularExpression('/PENDIENTES 2 Sin decidir al cierre/i', $texto);
    }

    public function test_el_dia_1_guarda_el_mes_anterior_y_no_regenera_sin_force(): void
    {
        [$proyecto, $unidad] = $this->estructura();
        $this->solicitud($proyecto, $unidad, 'Solicitud de diciembre', '2026-12-15 12:00');

        $this->ahora('2027-01-01 01:00');
        $this->artisan('reportes:generar-historial-solicitudes-residente')->assertSuccessful();

        $carpeta = "reportes/{$proyecto->getKey()}/solicitudes_residente";
        Storage::disk('reportes')->assertExists("{$carpeta}/diario/2026-12-31.pdf");
        Storage::disk('reportes')->assertExists("{$carpeta}/mensual/2026-12.pdf");

        $mensual = $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf"));
        $this->assertStringContainsString('Solicitud de diciembre', $mensual);
        $this->assertStringContainsString('Movimientos por día', $mensual);
        $this->assertStringContainsString('Sin datos', $this->texto((string) Storage::disk('reportes')->get("{$carpeta}/diario/2026-12-31.pdf")));

        Storage::disk('reportes')->put("{$carpeta}/mensual/2026-12.pdf", 'ORIGINAL');
        $this->artisan('reportes:generar-historial-solicitudes-residente --tipo=mensual')->assertSuccessful();
        $this->assertSame('ORIGINAL', Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf"));
        $this->artisan('reportes:generar-historial-solicitudes-residente --tipo=mensual --force')->assertSuccessful();
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('reportes')->get("{$carpeta}/mensual/2026-12.pdf"));
    }

    public function test_omite_proyectos_con_el_modulo_deshabilitado(): void
    {
        [$proyecto] = $this->estructura();
        $proyecto->update(['modulos_deshabilitados' => ['solicitudes_residente']]);

        $this->ahora('2026-12-10 01:00');
        $this->artisan('reportes:generar-historial-solicitudes-residente')->assertSuccessful();

        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_vista_previa_entrega_un_pdf_de_hoy_sin_guardarlo(): void
    {
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->solicitud($proyecto, $unidad, 'Solicitud de ayer', '2026-12-09 09:00');
        $this->solicitud($proyecto, $unidad, 'Solicitud de hoy', '2026-12-10 09:30');

        $this->ahora('2026-12-10 15:00');
        Sanctum::actingAs($admin);
        $respuesta = $this->get(self::BASE.'/vista-previa', $this->cabecera($proyecto))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Reporte-Parcial', '1');

        $this->assertStringContainsString(
            'historial_solicitudes_residente_parcial_2026-12-10.pdf',
            (string) $respuesta->headers->get('Content-Disposition'),
        );
        $texto = $this->texto((string) $respuesta->getContent());
        $this->assertStringContainsString('Vista previa parcial', $texto);
        $this->assertStringContainsString('Solicitud de hoy', $texto);
        $this->assertStringNotContainsString('Solicitud de ayer', $texto);
        $this->assertSame([], Storage::disk('reportes')->allFiles());
    }

    public function test_recupera_lista_y_descarga_un_dia_pasado(): void
    {
        [$proyecto, $unidad, $admin] = $this->estructura();
        $this->solicitud($proyecto, $unidad, 'Solicitud antigua', '2026-12-01 11:00');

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
        $this->assertStringContainsString('Solicitud antigua', $this->texto((string) $descarga->getContent()));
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
        Storage::disk('reportes')->put("reportes/{$otro->getKey()}/solicitudes_residente/diario/2026-12-01.pdf", '%PDF-otro');

        Sanctum::actingAs($admin);
        $this->getJson(self::BASE, $this->cabecera($proyecto))
            ->assertOk()
            ->assertJsonCount(0, 'reportes');
        $this->getJson(self::BASE.'/diario/2026-12-01/descargar', $this->cabecera($proyecto))
            ->assertNotFound();
    }

    public function test_admin_y_conserje_acceden_y_residente_propietario_o_modulo_deshabilitado_no(): void
    {
        [$proyecto, , $admin] = $this->estructura();

        Sanctum::actingAs($admin);
        $this->getJson(self::BASE, $this->cabecera($proyecto))->assertOk();
        Sanctum::actingAs($this->miembro($proyecto, 'conserje'));
        $this->getJson(self::BASE, $this->cabecera($proyecto))->assertOk();

        foreach (['residente', 'propietario'] as $rol) {
            Sanctum::actingAs($this->miembro($proyecto, $rol));
            $this->getJson(self::BASE, $this->cabecera($proyecto))->assertForbidden();
            $this->get(self::BASE.'/vista-previa', $this->cabecera($proyecto))->assertForbidden();
        }

        $proyecto->update(['modulos_deshabilitados' => ['solicitudes_residente']]);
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

    private function solicitud(
        Proyecto $proyecto,
        UnidadPrincipal $unidad,
        string $nombre,
        string $recibidaLocal,
        string $vinculo = 'propietario',
        string $origen = 'autoregistro',
        int $personas = 1,
        int $mascotas = 0,
    ): SolicitudResidente {
        $this->ahora($recibidaLocal);

        $solicitud = SolicitudResidenteFactory::new()->create([
            'proyecto_id' => $proyecto->getKey(),
            'unidad_principal_id' => $unidad->getKey(),
            'tipo_solicitud' => $vinculo,
            'origen' => $origen,
        ]);

        for ($i = 0; $i < $personas; $i++) {
            // Datos de contacto ficticios: el PDF no debe mostrarlos.
            $solicitud->personas()->create([
                'nombre' => $i === 0 ? $nombre : 'Acompañante '.$i,
                'rut' => (20000000 + $solicitud->getKey() * 10 + $i).'-5',
                'email' => "persona{$solicitud->getKey()}-{$i}@example.test",
                'telefono' => '+56911111111',
                'telefono_emergencia' => '+56922222222',
                'nombre_emergencia' => 'Contacto de emergencia',
                'tipo_vinculo' => $vinculo,
                'es_principal' => $i === 0,
            ]);
        }
        for ($i = 0; $i < $mascotas; $i++) {
            SolicitudResidenteMascota::query()->create(['solicitud_id' => $solicitud->getKey(), 'nombre' => 'Mascota '.$i, 'especie' => 'perro', 'raza' => 'Mestizo', 'microchip' => null]);
        }

        return $solicitud;
    }

    private function decidir(SolicitudResidente $solicitud, User $admin, string $estado, string $decididaLocal, ?string $motivo = null): void
    {
        $this->ahora($decididaLocal);

        $solicitud->update([
            'estado' => $estado,
            'decidido_por_id' => $admin->getKey(),
            'decidido_at' => now(),
            'motivo_rechazo' => $motivo,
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
