<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\User;
use Features\Asistente\Data\Repositories\OllamaRepository;
use Features\Asistente\Domain\Entities\PaginasDocumento;
use Features\Asistente\Domain\Repositories\ExtractorPdfInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AsistenteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->app->instance(ExtractorPdfInterface::class, new class implements ExtractorPdfInterface
        {
            public function extraer(string $rutaFisica): PaginasDocumento
            {
                return new PaginasDocumento([
                    1 => 'El quincho está en el piso 7 y tiene capacidad para 25 personas.',
                    2 => 'Los estacionamientos de visita son el 14, 15, 16 y 17.',
                ]);
            }
        });
    }

    private function adminConProyecto(): array
    {
        $proyecto = Proyecto::factory()->create();
        $admin = User::factory()->administrador()->create();
        $admin->proyectos()->attach($proyecto);
        Sanctum::actingAs($admin);

        return [$admin, $proyecto];
    }

    public function test_admin_puede_subir_un_pdf_a_su_proyecto(): void
    {
        [, $proyecto] = $this->adminConProyecto();

        $response = $this->post(
            '/api/admin/asistente/documento',
            [
                'archivo' => UploadedFile::fake()->create('reglamento.pdf', 100, 'application/pdf'),
                'proyecto_id' => $proyecto->getKey(),
            ],
            ['Accept' => 'application/json'],
        );

        $response->assertCreated()
            ->assertJsonPath('documento.nombre', 'reglamento.pdf')
            ->assertJsonPath('documento.paginas', 2);

        $this->assertDatabaseHas('documentos', [
            'proyecto_id' => $proyecto->getKey(),
            'nombre_original' => 'reglamento.pdf',
        ]);
    }

    public function test_solo_se_permite_un_pdf_por_proyecto(): void
    {
        [, $proyecto] = $this->adminConProyecto();
        Documento::factory()->create(['proyecto_id' => $proyecto->getKey()]);

        $response = $this->post(
            '/api/admin/asistente/documento',
            [
                'archivo' => UploadedFile::fake()->create('otro.pdf', 100, 'application/pdf'),
                'proyecto_id' => $proyecto->getKey(),
            ],
            ['Accept' => 'application/json'],
        );

        $response->assertStatus(409);
    }

    public function test_admin_no_puede_subir_a_un_proyecto_ajeno(): void
    {
        $this->adminConProyecto();
        $ajeno = Proyecto::factory()->create();

        $response = $this->post(
            '/api/admin/asistente/documento',
            [
                'archivo' => UploadedFile::fake()->create('reglamento.pdf', 100, 'application/pdf'),
                'proyecto_id' => $ajeno->getKey(),
            ],
            ['Accept' => 'application/json'],
        );

        $response->assertNotFound();
    }

    public function test_admin_puede_eliminar_el_documento(): void
    {
        [, $proyecto] = $this->adminConProyecto();
        Documento::factory()->create(['proyecto_id' => $proyecto->getKey()]);

        $response = $this->deleteJson('/api/admin/asistente/documento', [
            'proyecto_id' => $proyecto->getKey(),
        ], ['X-Proyecto-Id' => (string) $proyecto->getKey()]);

        $response->assertNoContent();
        $this->assertDatabaseMissing('documentos', ['proyecto_id' => $proyecto->getKey()]);
    }

    public function test_residente_consulta_y_recibe_fuentes(): void
    {
        $proyecto = Proyecto::factory()->create();
        $residente = User::factory()->create([
            'rol' => 'residente',
            'proyecto_id' => $proyecto->getKey(),
        ]);
        Documento::factory()->create(['proyecto_id' => $proyecto->getKey()]);
        Sanctum::actingAs($residente);

        Http::fake([
            '*/api/chat' => Http::response([
                'message' => ['content' => 'El quincho está en el piso 7 [Página 1].'],
            ]),
        ]);

        $response = $this->postJson('/api/residente/asistente/consultas', [
            'pregunta' => '¿Dónde está el quincho?',
        ]);

        $response->assertOk()
            ->assertJsonPath('respuesta', 'El quincho está en el piso 7 [Página 1].')
            ->assertJsonPath('fuentes.0.pagina', 1);
    }

    public function test_residente_sin_documento_recibe_404(): void
    {
        $proyecto = Proyecto::factory()->create();
        $residente = User::factory()->create([
            'rol' => 'residente',
            'proyecto_id' => $proyecto->getKey(),
        ]);
        Sanctum::actingAs($residente);

        $this->postJson('/api/residente/asistente/consultas', [
            'pregunta' => '¿Dónde está el quincho?',
        ])->assertNotFound();
    }

    public function test_modelo_no_disponible_devuelve_503(): void
    {
        $proyecto = Proyecto::factory()->create();
        $residente = User::factory()->create([
            'rol' => 'residente',
            'proyecto_id' => $proyecto->getKey(),
        ]);
        Documento::factory()->create(['proyecto_id' => $proyecto->getKey()]);
        Sanctum::actingAs($residente);

        Http::fake([
            '*/api/chat' => Http::response(['error' => 'boom'], 500),
        ]);

        $this->postJson('/api/residente/asistente/consultas', [
            'pregunta' => '¿Dónde está el quincho?',
        ])->assertStatus(503);
    }

    public function test_admin_no_puede_consultar_como_residente(): void
    {
        $this->adminConProyecto();

        $this->postJson('/api/residente/asistente/consultas', [
            'pregunta' => '¿Dónde está el quincho?',
        ])->assertForbidden();
    }

    public function test_residente_no_puede_subir_documentos(): void
    {
        $proyecto = Proyecto::factory()->create();
        $residente = User::factory()->create([
            'rol' => 'residente',
            'proyecto_id' => $proyecto->getKey(),
        ]);
        Sanctum::actingAs($residente);

        $this->post(
            '/api/admin/asistente/documento',
            ['archivo' => UploadedFile::fake()->create('x.pdf', 100, 'application/pdf')],
            ['Accept' => 'application/json'],
        )->assertForbidden();
    }

    public function test_superadmin_no_puede_subir_documentos(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->post(
            '/api/admin/asistente/documento',
            ['archivo' => UploadedFile::fake()->create('x.pdf', 100, 'application/pdf')],
            ['Accept' => 'application/json'],
        )->assertForbidden();
    }

    public function test_archivo_que_no_es_pdf_es_rechazado(): void
    {
        [, $proyecto] = $this->adminConProyecto();

        $this->post(
            '/api/admin/asistente/documento',
            ['archivo' => UploadedFile::fake()->create('notas.txt', 10, 'text/plain')],
            ['Accept' => 'application/json', 'X-Proyecto-Id' => (string) $proyecto->getKey()],
        )->assertStatus(422);
    }

    public function test_documento_que_excede_el_presupuesto_es_rechazado(): void
    {
        $this->app->instance(ExtractorPdfInterface::class, new class implements ExtractorPdfInterface
        {
            public function extraer(string $rutaFisica): PaginasDocumento
            {
                return new PaginasDocumento([1 => str_repeat('contenido ', 5000)]);
            }
        });

        [, $proyecto] = $this->adminConProyecto();

        $this->post(
            '/api/admin/asistente/documento',
            [
                'archivo' => UploadedFile::fake()->create('grande.pdf', 100, 'application/pdf'),
            ],
            ['Accept' => 'application/json', 'X-Proyecto-Id' => (string) $proyecto->getKey()],
        )->assertStatus(422);
    }

    public function test_prompt_distingue_preguntas_fuera_de_contexto_y_respuestas_ausentes(): void
    {
        $proyecto = Proyecto::factory()->create();
        $residente = User::factory()->create([
            'rol' => 'residente',
            'proyecto_id' => $proyecto->getKey(),
        ]);
        Documento::factory()->create(['proyecto_id' => $proyecto->getKey()]);
        Sanctum::actingAs($residente);

        Http::fake([
            '*/api/chat' => Http::response([
                'message' => ['content' => OllamaRepository::RESPUESTA_FUERA_DE_CONTEXTO],
            ]),
        ]);

        $this->postJson('/api/residente/asistente/consultas', [
            'pregunta' => '¿Quién ganó el mundial?',
        ])
            ->assertOk()
            ->assertJsonPath('respuesta', OllamaRepository::RESPUESTA_FUERA_DE_CONTEXTO)
            ->assertJsonPath('fuentes', []);

        Http::assertSent(function (Request $request): bool {
            $system = collect($request['messages'])->firstWhere('role', 'system');

            return is_array($system)
                && str_contains(
                    (string) ($system['content'] ?? ''),
                    OllamaRepository::RESPUESTA_FUERA_DE_CONTEXTO,
                )
                && str_contains(
                    (string) ($system['content'] ?? ''),
                    OllamaRepository::RESPUESTA_NO_ENCONTRADA,
                );
        });
    }

    public function test_sin_cupo_responde_ocupado_sin_llamar_al_modelo(): void
    {
        config()->set('services.ollama.max_concurrentes', 1);
        $this->residenteConDocumento();
        Http::fake();

        $ocupado = Cache::lock('asistente:cupo:1', 60);
        $this->assertTrue($ocupado->get());

        $this->postJson('/api/residente/asistente/consultas', ['pregunta' => '¿Dónde está el quincho?'])
            ->assertStatus(503)
            ->assertHeader('Retry-After', '30')
            ->assertJsonPath(
                'message',
                'El asistente está atendiendo muchas consultas en este momento. Intenta nuevamente en unos segundos.',
            );

        Http::assertNothingSent();
        $ocupado->release();
    }

    public function test_cada_consulta_libera_su_cupo_al_terminar(): void
    {
        config()->set('services.ollama.max_concurrentes', 1);
        $this->residenteConDocumento();
        Http::fake(['*/api/chat' => Http::response(['message' => ['content' => 'Piso 7 [Página 1].']])]);

        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/api/residente/asistente/consultas', ['pregunta' => '¿Dónde está el quincho?'])
                ->assertOk();
        }

        $this->assertTrue(Cache::lock('asistente:cupo:1', 60)->get());
    }

    public function test_si_el_modelo_falla_el_cupo_tambien_se_libera(): void
    {
        config()->set('services.ollama.max_concurrentes', 1);
        $this->residenteConDocumento();
        Http::fake(['*/api/chat' => Http::response(['error' => 'boom'], 500)]);

        $this->postJson('/api/residente/asistente/consultas', ['pregunta' => '¿Dónde está el quincho?'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'El modelo de IA no devolvió una respuesta válida.');

        $this->assertTrue(Cache::lock('asistente:cupo:1', 60)->get());
    }

    public function test_sin_documento_no_ocupa_cupo(): void
    {
        config()->set('services.ollama.max_concurrentes', 1);
        $proyecto = Proyecto::factory()->create();
        Sanctum::actingAs(User::factory()->create(['rol' => 'residente', 'proyecto_id' => $proyecto->getKey()]));

        $ocupado = Cache::lock('asistente:cupo:1', 60);
        $ocupado->get();

        $this->postJson('/api/residente/asistente/consultas', ['pregunta' => '¿Dónde está el quincho?'])
            ->assertNotFound();

        $ocupado->release();
    }

    public function test_una_persona_puede_hacer_seis_preguntas_por_minuto(): void
    {
        $this->residenteConDocumento();
        Http::fake(['*/api/chat' => Http::response(['message' => ['content' => 'Piso 7 [Página 1].']])]);

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/residente/asistente/consultas', ['pregunta' => '¿Dónde está el quincho?'])
                ->assertOk();
        }

        $this->postJson('/api/residente/asistente/consultas', ['pregunta' => '¿Dónde está el quincho?'])
            ->assertStatus(429);
    }

    private function residenteConDocumento(): void
    {
        $proyecto = Proyecto::factory()->create();
        Documento::factory()->create(['proyecto_id' => $proyecto->getKey()]);
        Sanctum::actingAs(User::factory()->create([
            'rol' => 'residente',
            'proyecto_id' => $proyecto->getKey(),
        ]));
    }
}
