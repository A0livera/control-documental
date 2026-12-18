<?php

namespace Tests\Feature;

use App\Enums\EstadoVersion;
use App\Enums\Rol;
use App\Models\Documento;
use App\Models\User;
use App\Support\PdfDeEjemplo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class DocumentosTest extends TestCase
{
    use RefreshDatabase;

    private User $autor;

    private User $aprobador;

    private User $lector;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
        $this->autor = User::factory()->create(['rol' => Rol::Autor]);
        $this->aprobador = User::factory()->create(['rol' => Rol::Aprobador]);
        $this->lector = User::factory()->create(['rol' => Rol::Lector]);
    }

    public function test_hay_que_iniciar_sesion(): void
    {
        $documento = $this->vigente();
        $this->app['auth']->logout();

        $this->get('/documentos')->assertRedirect('/login');
        $this->get(route('documentos.show', $documento))->assertRedirect('/login');
        $this->get(route('versiones.archivo', $documento->vigente))->assertRedirect('/login');
    }

    public function test_el_codigo_se_asigna_por_tipo(): void
    {
        $this->assertSame('PRO-001', $this->crear()->codigo);
        $this->assertSame('PRO-002', $this->crear()->codigo);
        $this->assertSame('POL-001', $this->crear($this->autor, 'politica')->codigo);
    }

    public function test_recorrido_completo_hasta_reemplazar_la_version_vigente(): void
    {
        $this->travelTo('2026-03-10 09:00');
        $documento = $this->vigente();

        $this->assertSame('2027-03-10', $documento->revisar_en->toDateString());
        $this->assertSame($this->aprobador->id, $documento->vigente->aprobador_id);

        $this->versionNueva($documento)->assertSessionHasNoErrors();
        $this->assertSame(1, $documento->vigente()->first()->numero, 'La anterior sigue vigente mientras se trabaja en la nueva.');

        $this->aprobar($documento);

        $this->assertSame(
            [2 => EstadoVersion::Vigente, 1 => EstadoVersion::Reemplazada],
            $documento->versiones()->get()->pluck('estado', 'numero')->all(),
        );
        $this->assertSame(6, $documento->eventos()->count());
    }

    public function test_nadie_aprueba_su_propia_version(): void
    {
        $documento = $this->crear($this->aprobador);
        $version = $documento->abierta;
        $this->actingAs($this->aprobador)->patch(route('versiones.enviar', $version));

        $this->patch(route('versiones.aprobar', $version))->assertSessionHasErrors('accion');
        $this->assertSame(EstadoVersion::EnRevision, $version->fresh()->estado);
        $this->get(route('documentos.show', $documento))->assertOk()->assertSee('debe aprobarla otra persona');
    }

    public function test_un_borrador_no_se_aprueba_sin_revision(): void
    {
        $version = $this->crear()->abierta;

        $this->actingAs($this->aprobador)->patch(route('versiones.aprobar', $version))->assertSessionHasErrors('accion');
        $this->assertSame(EstadoVersion::Borrador, $version->fresh()->estado);
    }

    public function test_devolver_pide_motivo_y_permite_corregir(): void
    {
        $documento = $this->crear();
        $version = $documento->abierta;
        $this->patch(route('versiones.enviar', $version));

        $this->actingAs($this->aprobador)->patch(route('versiones.devolver', $version))->assertSessionHasErrors('motivo');
        $this->patch(route('versiones.devolver', $version), ['motivo' => 'Falta la portada'])->assertSessionHasNoErrors();
        $this->actingAs($this->autor)->get(route('documentos.show', $documento))->assertSee('Falta la portada');

        $this->put(route('versiones.update', $version), ['cambios' => 'Con portada', 'archivo' => $this->pdf('corregido')])->assertSessionHasNoErrors();

        $corregida = $version->fresh();
        $this->assertSame('Con portada', $corregida->cambios);
        $this->assertSame([$corregida->ruta], Storage::allFiles(), 'El archivo anterior del borrador no se queda suelto.');
        $this->assertSame(hash('sha256', Storage::get($corregida->ruta)), $corregida->huella);
    }

    public function test_solo_su_autor_cambia_un_borrador(): void
    {
        $version = $this->crear()->abierta;
        $this->actingAs(User::factory()->create(['rol' => Rol::Autor]));

        $this->put(route('versiones.update', $version), ['cambios' => 'x', 'archivo' => $this->pdf()])->assertForbidden();
        $this->patch(route('versiones.enviar', $version))->assertForbidden();
    }

    public function test_no_puede_haber_dos_versiones_en_trabajo(): void
    {
        $documento = $this->crear();

        $this->versionNueva($documento)->assertSessionHasErrors('accion');
        $this->assertSame(1, $documento->versiones()->count());
        $this->assertCount(1, Storage::allFiles(), 'El archivo rechazado no se queda suelto.');
    }

    public function test_el_lector_solo_ve_lo_vigente(): void
    {
        $borrador = $this->crear(titulo: 'Documento sin aprobar');
        $vigente = $this->vigente('Documento aprobado');
        $this->versionNueva($vigente);
        $this->actingAs($this->lector);

        $this->get('/documentos')->assertSee('Documento aprobado')->assertDontSee('Documento sin aprobar')->assertDontSee('Borrador');
        $this->get('/documentos?ver=borradores')->assertSee('Documento aprobado');
        $this->get(route('documentos.show', $borrador))->assertForbidden();
        $this->get(route('versiones.archivo', $borrador->abierta))->assertForbidden();
        $this->get(route('versiones.archivo', $vigente->abierta()->first()))->assertForbidden();
        $this->get(route('versiones.archivo', $vigente->vigente))->assertDownload("{$vigente->codigo}-v1.pdf");
        $this->get(route('documentos.show', $vigente))->assertOk()->assertDontSee('Historial')->assertDontSee('en trabajo');
    }

    public function test_quien_redacta_ve_en_su_mesa_solo_lo_suyo(): void
    {
        $version = $this->crear(titulo: 'Borrador propio')->abierta;
        $this->crear($this->aprobador, titulo: 'Borrador ajeno');
        $this->actingAs($this->autor)->patch(route('versiones.enviar', $version));
        $this->actingAs($this->aprobador)->patch(route('versiones.devolver', $version), ['motivo' => 'Falta la firma']);

        $this->actingAs($this->autor)->get('/documentos')
            ->assertSee('Falta la firma')
            ->assertSee(route('versiones.enviar', $version))
            ->assertViewHas('panel', fn (array $panel) => $panel['borradores']->modelKeys() === [$version->id]);

        $this->put(route('versiones.update', $version), ['cambios' => 'Firmado', 'archivo' => $this->pdf('firmado')]);
        $this->get('/documentos')->assertDontSee('Falta la firma');
    }

    public function test_la_bandeja_ofrece_lo_mas_antiguo_y_nunca_lo_propio(): void
    {
        $this->travelTo('2026-03-10 09:00');
        $propia = $this->crear($this->aprobador)->abierta;
        $this->patch(route('versiones.enviar', $propia));
        $this->get('/documentos')->assertSee('Todo revisado');

        $primera = $this->crear()->abierta;
        $this->patch(route('versiones.enviar', $primera));
        $this->travel(1)->days();
        $segunda = $this->crear()->abierta;
        $this->patch(route('versiones.enviar', $segunda));

        $this->actingAs($this->aprobador)->get('/documentos')
            ->assertSee('hay 2 documentos por revisar')
            ->assertSee(route('versiones.aprobar', $primera))
            ->assertDontSee(route('versiones.aprobar', $segunda))
            ->assertDontSee(route('versiones.aprobar', $propia));
        $this->get('/documentos?q=compras')->assertDontSee('por revisar');
    }

    public function test_cada_rol_tiene_sus_limites(): void
    {
        $documento = $this->vigente();
        $this->versionNueva($documento);
        $abierta = $documento->abierta()->first();

        $this->patch(route('versiones.aprobar', $abierta))->assertForbidden();
        $this->patch(route('versiones.devolver', $abierta), ['motivo' => 'x'])->assertForbidden();
        $this->patch(route('documentos.retirar', $documento), ['motivo' => 'x'])->assertForbidden();

        $this->actingAs($this->lector);
        $this->get(route('documentos.create'))->assertForbidden();
        $this->post(route('documentos.store'), $this->datos())->assertForbidden();
        $this->versionNueva($documento, $this->lector)->assertForbidden();
    }

    public function test_retirar_conserva_el_documento_pero_deja_de_estar_vigente(): void
    {
        $documento = $this->vigente();

        $this->actingAs($this->aprobador)->patch(route('documentos.retirar', $documento), ['motivo' => 'Ya no aplica'])->assertSessionHasNoErrors();

        $this->assertSame(EstadoVersion::Obsoleta, $documento->versiones()->first()->estado);
        $this->get(route('documentos.show', $documento))->assertSee('ya no debe usarse')->assertSee('Ya no aplica');
        $this->versionNueva($documento)->assertSessionHasErrors('accion');
        $this->actingAs($this->lector)->get(route('documentos.show', $documento))->assertForbidden();
    }

    public function test_no_se_retira_con_una_version_en_trabajo(): void
    {
        $documento = $this->vigente();
        $this->versionNueva($documento);

        $this->actingAs($this->aprobador)->patch(route('documentos.retirar', $documento), ['motivo' => 'x'])->assertSessionHasErrors('accion');
        $this->assertNull($documento->fresh()->retirado_en);
    }

    public function test_rechaza_archivos_que_no_son_lo_que_dicen(): void
    {
        $this->actingAs($this->autor);

        foreach ([
            $this->subida('falso.pdf', '<?php echo 1;'),
            $this->subida('real.php', PdfDeEjemplo::crear('a', 'b')),
            $this->subida('grande.pdf', PdfDeEjemplo::crear('a', str_repeat('b', 2100 * 1024))),
            null,
        ] as $archivo) {
            $this->post(route('documentos.store'), [...$this->datos(), 'archivo' => $archivo])->assertSessionHasErrors('archivo');
        }

        $this->assertSame(0, Documento::count());
        $this->assertSame([], Storage::allFiles());
    }

    public function test_acepta_word_y_excel_sin_importar_el_orden_interno(): void
    {
        $this->actingAs($this->autor);

        foreach (['docx' => 'word/document.xml', 'xlsx' => 'xl/workbook.xml'] as $extension => $principal) {
            foreach ([['[Content_Types].xml', '_rels/.rels', $principal], [$principal, '_rels/.rels', '[Content_Types].xml']] as $orden) {
                $archivo = $this->subida("archivo.{$extension}", $this->office($orden));
                $this->post(route('documentos.store'), [...$this->datos(), 'archivo' => $archivo])->assertSessionHasNoErrors();
            }
        }

        $this->assertSame(4, Documento::count());
    }

    public function test_buscar_y_filtrar(): void
    {
        $this->travelTo('2025-01-10 09:00');
        $this->vigente('Compras menores');
        $this->travelTo('2026-03-10 09:00');
        $this->vigente('Limpieza general');
        $this->crear(titulo: 'Respaldo semanal');

        $this->get('/documentos?q=compras')->assertSee('Compras menores')->assertDontSee('Limpieza general');
        $this->get('/documentos?ver=vencidos')->assertSee('Compras menores')->assertDontSee('Limpieza general');
        $this->get('/documentos?ver=borradores')->assertSee('Respaldo semanal')->assertDontSee('Compras menores');
        $this->get('/documentos?tipo=manual')->assertSee('No hay documentos');
        $this->get('/documentos?q[]=a&ver[]=b&tipo[]=c')->assertOk();
    }

    private function crear(?User $autor = null, string $tipo = 'procedimiento', string $titulo = 'Compras'): Documento
    {
        $this->actingAs($autor ?? $this->autor)
            ->post(route('documentos.store'), [...$this->datos(), 'tipo' => $tipo, 'titulo' => $titulo])
            ->assertSessionHasNoErrors();

        return Documento::latest('id')->first();
    }

    private function vigente(string $titulo = 'Compras'): Documento
    {
        $documento = $this->crear(titulo: $titulo);
        $this->aprobar($documento);

        return $documento->fresh();
    }

    /** Termina con la sesión de quien escribió la versión. */
    private function aprobar(Documento $documento): void
    {
        $version = $documento->abierta()->first();
        $this->actingAs($this->autor)->patch(route('versiones.enviar', $version))->assertSessionHasNoErrors();
        $this->actingAs($this->aprobador)->patch(route('versiones.aprobar', $version))->assertSessionHasNoErrors();
        $this->actingAs($this->autor);
    }

    private function versionNueva(Documento $documento, ?User $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->autor)
            ->post(route('versiones.store', $documento), ['cambios' => 'Cambios', 'archivo' => $this->pdf('nueva')]);
    }

    /** @return array<string, mixed> */
    private function datos(): array
    {
        return ['tipo' => 'procedimiento', 'titulo' => 'Compras', 'area' => 'Administración', 'archivo' => $this->pdf()];
    }

    private function pdf(string $texto = 'prueba'): UploadedFile
    {
        return $this->subida('documento.pdf', PdfDeEjemplo::crear('Prueba', $texto));
    }

    /** Los archivos simulados de Laravel deducen el tipo por el nombre; este se examina de verdad. */
    private function subida(string $nombre, string $contenido): UploadedFile
    {
        file_put_contents($ruta = tempnam(sys_get_temp_dir(), 'doc'), $contenido);
        $this->beforeApplicationDestroyed(fn () => @unlink($ruta));

        return new UploadedFile($ruta, $nombre, test: true);
    }

    /** @param  array<int, string>  $partes */
    private function office(array $partes): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'doc');
        $zip = new ZipArchive;
        $zip->open($ruta, ZipArchive::OVERWRITE);
        foreach ($partes as $parte) {
            $zip->addFromString($parte, '<?xml version="1.0"?><raiz/>');
        }
        $zip->close();
        $contenido = file_get_contents($ruta);
        unlink($ruta);

        return $contenido;
    }
}
