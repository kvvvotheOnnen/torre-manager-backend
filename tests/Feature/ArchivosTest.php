<?php

namespace Tests\Feature;

use App\Models\Paquete;
use App\Models\Proyecto;
use App\Models\User;
use Features\Archivos\Data\AlmacenEnDisco;
use Features\Archivos\Data\AlmacenS3Compatible;
use Features\Archivos\Domain\Contracts\AlmacenArchivos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ArchivosTest extends TestCase
{
    use RefreshDatabase;

    private AlmacenArchivos $almacen;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->almacen = new AlmacenEnDisco('public');
    }

    public function test_guarda_el_archivo_en_la_carpeta_con_extension(): void
    {
        $ruta = $this->almacen->guardar('contenido', 'foto.JPG', 'servicios/1');

        $this->assertStringStartsWith('servicios/1/', $ruta);
        $this->assertStringEndsWith('.jpg', $ruta);
        Storage::disk('public')->assertExists($ruta);
    }

    public function test_reemplazar_elimina_el_archivo_anterior(): void
    {
        $anterior = $this->almacen->guardar('viejo', 'foto.png', 'paquetes');
        $nueva = $this->almacen->reemplazar($anterior, 'nuevo', 'foto.png', 'paquetes');

        Storage::disk('public')->assertMissing($anterior);
        Storage::disk('public')->assertExists($nueva);
    }

    public function test_el_disco_s3_envia_acl_compatible_con_bucket_owner_enforced(): void
    {
        $this->assertSame(
            'bucket-owner-full-control',
            config('filesystems.disks.s3.options.ACL'),
        );
    }

    public function test_url_y_existe_toleran_rutas_vacias(): void
    {
        $this->assertNull($this->almacen->url(null));
        $this->assertNull($this->almacen->url('   '));
        $this->assertFalse($this->almacen->existe(null));

        $this->almacen->eliminar(null);

        $this->assertFalse($this->almacen->existe('paquetes/no-existe.jpg'));
    }

    public function test_el_comando_borra_huerfanos_y_conserva_referenciados(): void
    {
        Storage::disk('public')->put('paquetes/en-uso.jpg', 'x');
        Storage::disk('public')->put('paquetes/huerfano.jpg', 'x');
        Storage::disk('public')->put('servicios/huerfano.jpg', 'x');

        Paquete::factory()->create(['foto_path' => 'paquetes/en-uso.jpg']);

        $this->artisan('archivos:limpiar-huerfanos')->assertSuccessful();

        Storage::disk('public')->assertExists('paquetes/en-uso.jpg');
        Storage::disk('public')->assertMissing('paquetes/huerfano.jpg');
        Storage::disk('public')->assertMissing('servicios/huerfano.jpg');
    }

    public function test_el_comando_no_borra_nada_con_dry_run(): void
    {
        Storage::disk('public')->put('paquetes/huerfano.jpg', 'x');

        $this->artisan('archivos:limpiar-huerfanos', ['--dry-run' => true])->assertSuccessful();

        Storage::disk('public')->assertExists('paquetes/huerfano.jpg');
    }

    public function test_el_comando_conserva_adjuntos_de_comunicados_y_no_toca_proyectos(): void
    {
        Storage::disk('public')->put('comunicados/en-uso.pdf', 'x');
        Storage::disk('public')->put('comunicados/huerfano.pdf', 'x');
        Storage::disk('public')->put('proyectos/reglamento.pdf', 'x');

        $proyecto = Proyecto::factory()->create();
        $autor = User::factory()->create();

        DB::table('comunicados')->insert([
            'proyecto_id' => $proyecto->getKey(),
            'tipo' => 'noticia',
            'titulo' => 'Aviso de prueba',
            'mensaje' => 'Contenido de prueba.',
            'categoria' => 'general',
            'destinatarios' => 'todos',
            'estado' => 'publicada',
            'archivo_ruta' => 'comunicados/en-uso.pdf',
            'archivo_nombre' => 'aviso.pdf',
            'archivo_mime' => 'application/pdf',
            'requiere_confirmacion' => false,
            'autor_id' => $autor->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('archivos:limpiar-huerfanos')->assertSuccessful();

        Storage::disk('public')->assertExists('comunicados/en-uso.pdf');
        Storage::disk('public')->assertMissing('comunicados/huerfano.pdf');
        Storage::disk('public')->assertExists('proyectos/reglamento.pdf');
    }

    public function test_el_almacen_s3_compatible_guarda_y_no_expone_ruta_fisica(): void
    {
        Storage::fake('s3');

        $almacen = new AlmacenS3Compatible('s3');
        $ruta = $almacen->guardar('contenido', 'foto.jpg', 'paquetes/1');

        Storage::disk('s3')->assertExists($ruta);
        $this->assertTrue($almacen->existe($ruta));
        $this->assertNull($almacen->rutaFisica($ruta));

        $almacen->eliminar($ruta);

        $this->assertFalse($almacen->existe($ruta));
    }

    public function test_el_comando_migra_solo_las_carpetas_administradas_y_conserva_el_origen(): void
    {
        Storage::fake('s3');
        Storage::disk('public')->put('paquetes/foto.jpg', 'foto');
        Storage::disk('public')->put('comunicados/aviso.pdf', 'aviso');
        Storage::disk('public')->put('proyectos/reglamento.pdf', 'reglamento');

        $this->artisan('archivos:migrar-a-s3', [
            '--origen' => 'public',
            '--destino' => 's3',
        ])->assertSuccessful();

        Storage::disk('s3')->assertExists('paquetes/foto.jpg');
        Storage::disk('s3')->assertExists('comunicados/aviso.pdf');
        Storage::disk('s3')->assertMissing('proyectos/reglamento.pdf');
        Storage::disk('public')->assertExists('paquetes/foto.jpg');
    }

    public function test_el_comando_de_migracion_no_copia_nada_con_dry_run(): void
    {
        Storage::fake('s3');
        Storage::disk('public')->put('paquetes/foto.jpg', 'foto');

        $this->artisan('archivos:migrar-a-s3', [
            '--origen' => 'public',
            '--destino' => 's3',
            '--dry-run' => true,
        ])->assertSuccessful();

        Storage::disk('s3')->assertMissing('paquetes/foto.jpg');
        Storage::disk('public')->assertExists('paquetes/foto.jpg');
    }
}
