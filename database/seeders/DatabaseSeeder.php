<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\Documento;
use App\Models\User;
use App\Services\ControlDocumental;
use App\Support\PdfDeEjemplo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos ficticios para probar la aplicación. Pasan por las mismas reglas
     * que el uso normal, así que su historial es coherente.
     */
    public function run(ControlDocumental $control): void
    {
        $demostracion = config('documental.demostracion');

        // Las cuentas tienen una contraseña pública: solo valen para una demostración.
        if (app()->isProduction() && ! $demostracion) {
            throw new RuntimeException('Los datos de demostración no se cargan en producción.');
        }

        // Estos archivos los genera la aplicación: no hace falta cambiarlos.
        config(['documental.demostracion' => false]);

        $autor = $this->cuenta('Lucía Autora', 'autor@example.com', Rol::Autor);
        $aprobador = $this->cuenta('Marco Aprobador', 'aprobador@example.com', Rol::Aprobador);
        $this->cuenta('Elena Lectora', 'lector@example.com', Rol::Lector);

        $crear = fn (string $tipo, string $titulo, string $area): Documento => $control->crear(
            $autor, compact('tipo', 'titulo', 'area'), $this->archivo($titulo, 1),
        );
        $revisar = fn (Documento $d) => $control->enviarARevision($d->abierta()->first(), $autor);
        $aprobar = function (Documento $d) use ($control, $revisar, $aprobador) {
            $revisar($d);
            $control->aprobar($d->abierta()->first(), $aprobador);
        };

        // Aprobado hace más de un año: ya toca revisarlo.
        CarbonImmutable::withTestNow(now()->subMonths(13), fn () => $aprobar($crear('politica', 'Política de seguridad de la información', 'Tecnología')));

        $compras = CarbonImmutable::withTestNow(now()->subMonths(5), function () use ($crear, $aprobar) {
            $aprobar($crear('manual', 'Manual de bienvenida', 'Recursos Humanos'));
            $aprobar($compras = $crear('procedimiento', 'Procedimiento de compras', 'Administración'));
            $aprobar($crear('formato', 'Solicitud de vacaciones', 'Recursos Humanos'));

            return $compras;
        });

        CarbonImmutable::withTestNow(now()->subMonth(), function () use ($control, $compras, $autor, $aprobador, $aprobar, $crear) {
            $control->nuevaVersion($compras, $autor, 'Se agregan tres cotizaciones obligatorias', $this->archivo($compras->titulo, 2));
            $aprobar($compras);

            $aprobar($fax = $crear('instructivo', 'Envío de documentos por fax', 'Administración'));
            $control->retirar($fax, $aprobador, 'El servicio de fax dejó de usarse');
        });

        $revisar($crear('procedimiento', 'Respaldo de bases de datos', 'Tecnología'));

        $escaner = $crear('instructivo', 'Uso del escáner', 'Archivo');
        $revisar($escaner);
        $control->devolver($escaner->abierta()->first(), $aprobador, 'Falta explicar dónde se guardan los archivos');

        config(['documental.demostracion' => $demostracion]);
    }

    private function cuenta(string $nombre, string $correo, Rol $rol): User
    {
        return User::factory()->create(['name' => $nombre, 'email' => $correo, 'rol' => $rol]);
    }

    private function archivo(string $titulo, int $version): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('documento.pdf', PdfDeEjemplo::crear($titulo, "Versión {$version}. Documento ficticio de demostración."));
    }
}
