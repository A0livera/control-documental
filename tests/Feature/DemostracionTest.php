<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Documento;
use App\Models\User;
use App\Services\ControlDocumental;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemostracionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
    }

    public function test_en_produccion_no_se_cargan_datos_ficticios(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);

        (new DatabaseSeeder)->run(app(ControlDocumental::class));
    }

    public function test_los_datos_de_ejemplo_se_ven_con_los_tres_roles(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['documental.demostracion' => true]);

        (new DatabaseSeeder)->run(app(ControlDocumental::class));

        $this->assertTrue(config('documental.demostracion'));
        $this->assertSame(1, Documento::porRevisar()->count());

        foreach (User::all() as $usuario) {
            $this->actingAs($usuario)->get('/documentos')->assertOk();
            foreach (Documento::visiblesPara($usuario)->get() as $documento) {
                $this->get(route('documentos.show', $documento))->assertOk();
            }
        }
    }

    public function test_la_demostracion_no_guarda_el_archivo_subido(): void
    {
        config(['documental.demostracion' => true]);
        $autor = User::factory()->create(['rol' => Rol::Autor]);

        app(ControlDocumental::class)->crear(
            $autor,
            ['tipo' => 'manual', 'titulo' => 'Prueba', 'area' => 'Prueba'],
            UploadedFile::fake()->createWithContent('privado.docx', 'texto privado'),
        );

        $version = Documento::first()->abierta;
        $this->assertSame('pdf', $version->extension);
        $this->assertStringStartsWith('%PDF', Storage::get($version->ruta));
        $this->assertStringNotContainsString('texto privado', Storage::get($version->ruta));
    }

    public function test_solo_la_demostracion_muestra_el_aviso_y_las_cuentas(): void
    {
        $this->get('/login')->assertDontSee('Demostración pública')->assertDontSee('autor@example.com');

        config(['documental.demostracion' => true]);

        $this->get('/login')->assertSee('Demostración pública')->assertSee('autor@example.com');
    }
}
