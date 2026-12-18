<?php

namespace App\Services;

use App\Enums\EstadoVersion;
use App\Enums\TipoDocumento;
use App\Models\Documento;
use App\Models\User;
use App\Models\Version;
use App\Support\PdfDeEjemplo;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reglas del control documental.
 *
 * - Un documento tiene como máximo una versión vigente y una en trabajo.
 * - Nadie aprueba su propia versión.
 * - Ninguna versión se borra: queda como reemplazada u obsoleta.
 */
class ControlDocumental
{
    /** @param  array{tipo: string, titulo: string, area: string}  $datos */
    public function crear(User $autor, array $datos, UploadedFile $archivo): Documento
    {
        $tipo = TipoDocumento::from($datos['tipo']);

        return $this->conArchivo($archivo, fn (array $guardado) => DB::transaction(function () use ($autor, $tipo, $datos, $guardado) {
            $consecutivo = 1 + (int) Documento::where('tipo', $tipo)->lockForUpdate()->max('consecutivo');

            $documento = Documento::create([
                'codigo' => sprintf('%s-%03d', $tipo->prefijo(), $consecutivo),
                'tipo' => $tipo,
                'consecutivo' => $consecutivo,
                'titulo' => $datos['titulo'],
                'area' => $datos['area'],
            ]);

            $this->agregarVersion($documento, $autor, 1, 'Primera versión', $guardado);

            return $documento;
        }));
    }

    public function nuevaVersion(Documento $documento, User $autor, string $cambios, UploadedFile $archivo): Version
    {
        return $this->conArchivo($archivo, fn (array $guardado) => $this->conDocumento($documento, function (Documento $documento) use ($autor, $cambios, $guardado) {
            $this->exigir(! $documento->estaRetirado(), 'El documento está retirado y no admite versiones nuevas.');
            $this->exigir(! $documento->abierta()->exists(), 'Ya hay una versión en trabajo. Termínala antes de crear otra.');

            return $this->agregarVersion($documento, $autor, 1 + $documento->versiones()->max('numero'), $cambios, $guardado);
        }));
    }

    /** Cambia el archivo de un borrador, por ejemplo después de una devolución. */
    public function corregir(Version $version, User $usuario, string $cambios, UploadedFile $archivo): void
    {
        $anterior = $this->conArchivo($archivo, fn (array $guardado) => $this->conVersion($version, function (Version $version) use ($usuario, $cambios, $guardado) {
            $this->exigir($version->estado === EstadoVersion::Borrador, 'Solo se puede corregir un borrador.');
            $this->exigirAutoria($version, $usuario);

            $anterior = $version->ruta;
            $version->update(['cambios' => $cambios, ...$guardado]);
            $this->registrar($version->documento, $usuario, "Corrigió la versión {$version->numero}");

            return $anterior;
        }));

        Storage::delete($anterior);
    }

    public function enviarARevision(Version $version, User $usuario): void
    {
        $this->conVersion($version, function (Version $version) use ($usuario) {
            $this->exigir($version->estado === EstadoVersion::Borrador, 'Solo se puede enviar a revisión un borrador.');
            $this->exigirAutoria($version, $usuario);

            $version->update(['estado' => EstadoVersion::EnRevision]);
            $this->registrar($version->documento, $usuario, "Envió a revisión la versión {$version->numero}");
        });
    }

    public function devolver(Version $version, User $usuario, string $motivo): void
    {
        $this->conVersion($version, function (Version $version) use ($usuario, $motivo) {
            $this->exigir($version->estado === EstadoVersion::EnRevision, 'La versión ya no está en revisión.');

            $version->update(['estado' => EstadoVersion::Borrador]);
            $this->registrar($version->documento, $usuario, "Devolvió la versión {$version->numero}", $motivo);
        });
    }

    public function aprobar(Version $version, User $usuario): void
    {
        $this->conVersion($version, function (Version $version) use ($usuario) {
            $this->exigir($version->estado === EstadoVersion::EnRevision, 'La versión ya no está en revisión.');
            $this->exigir($version->autor_id !== $usuario->id, 'No puedes aprobar una versión que escribiste tú.');

            $documento = $version->documento;
            $documento->vigente()->update(['estado' => EstadoVersion::Reemplazada]);

            $version->update([
                'estado' => EstadoVersion::Vigente,
                'aprobador_id' => $usuario->id,
                'aprobada_en' => now(),
            ]);

            $documento->update(['revisar_en' => today()->addMonthsNoOverflow(config('documental.meses_vigencia'))]);
            $this->registrar($documento, $usuario, "Aprobó la versión {$version->numero}");
        });
    }

    /** Retira el documento completo: deja de estar vigente, pero se conserva. */
    public function retirar(Documento $documento, User $usuario, string $motivo): void
    {
        $this->conDocumento($documento, function (Documento $documento) use ($usuario, $motivo) {
            $this->exigir(! $documento->estaRetirado(), 'El documento ya está retirado.');
            $this->exigir(! $documento->abierta()->exists(), 'Hay una versión en trabajo. Termínala antes de retirar el documento.');

            $documento->vigente()->update(['estado' => EstadoVersion::Obsoleta]);
            $documento->update(['retirado_en' => now()]);
            $this->registrar($documento, $usuario, 'Retiró el documento', $motivo);
        });
    }

    /** @param  array<string, mixed>  $guardado */
    private function agregarVersion(Documento $documento, User $autor, int $numero, string $cambios, array $guardado): Version
    {
        $version = $documento->versiones()->create([
            'numero' => $numero,
            'estado' => EstadoVersion::Borrador,
            'cambios' => $cambios,
            'autor_id' => $autor->id,
            ...$guardado,
        ]);

        $this->registrar($documento, $autor, "Creó la versión {$numero}");

        return $version;
    }

    private function registrar(Documento $documento, User $usuario, string $accion, ?string $comentario = null): void
    {
        $documento->eventos()->create(['user_id' => $usuario->id, 'accion' => $accion, 'comentario' => $comentario]);
    }

    /** Vuelve a leer el documento dentro de la transacción, por si otra persona lo cambió. */
    private function conDocumento(Documento $documento, Closure $accion): mixed
    {
        return DB::transaction(fn () => $accion(Documento::lockForUpdate()->findOrFail($documento->id)));
    }

    private function conVersion(Version $version, Closure $accion): mixed
    {
        return DB::transaction(function () use ($version, $accion) {
            Documento::lockForUpdate()->findOrFail($version->documento_id);

            return $accion(Version::with('documento')->findOrFail($version->id));
        });
    }

    /** Guarda el archivo y lo quita si la acción falla, para no dejar archivos sueltos. */
    private function conArchivo(UploadedFile $archivo, Closure $accion): mixed
    {
        $extension = strtolower($archivo->getClientOriginalExtension());
        $contenido = $archivo->getContent();

        if (config('documental.demostracion')) {
            $extension = 'pdf';
            $contenido = PdfDeEjemplo::crear('Archivo de ejemplo', 'La demostración pública no guarda los archivos que se suben.');
        }

        $ruta = 'documentos/'.Str::uuid().'.'.$extension;
        $this->exigir(Storage::put($ruta, $contenido), 'No se pudo guardar el archivo. Inténtalo de nuevo.');

        try {
            return $accion([
                'ruta' => $ruta,
                'extension' => $extension,
                'tamano' => strlen($contenido),
                'huella' => hash('sha256', $contenido),
            ]);
        } catch (Throwable $error) {
            Storage::delete($ruta);

            throw $error;
        }
    }

    private function exigirAutoria(Version $version, User $usuario): void
    {
        $this->exigir($version->autor_id === $usuario->id, 'Solo quien escribió esta versión puede cambiarla.');
    }

    private function exigir(bool $condicion, string $mensaje): void
    {
        $condicion || throw new AccionNoPermitida($mensaje);
    }
}
