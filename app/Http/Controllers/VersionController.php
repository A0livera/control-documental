<?php

namespace App\Http\Controllers;

use App\Http\Requests\VersionRequest;
use App\Models\Documento;
use App\Models\Version;
use App\Services\ControlDocumental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VersionController extends Controller
{
    public function __construct(private readonly ControlDocumental $control) {}

    public function store(VersionRequest $request, Documento $documento): RedirectResponse
    {
        Gate::authorize('update', $documento);

        $version = $this->control->nuevaVersion($documento, $request->user(), $request->validated('cambios'), $request->file('archivo'));

        return back()->with('aviso', "Se creó la versión {$version->numero} como borrador.");
    }

    public function update(VersionRequest $request, Version $version): RedirectResponse
    {
        Gate::authorize('update', $version);

        $this->control->corregir($version, $request->user(), $request->validated('cambios'), $request->file('archivo'));

        return back()->with('aviso', 'Se actualizó el borrador.');
    }

    public function enviar(Request $request, Version $version): RedirectResponse
    {
        Gate::authorize('update', $version);

        $this->control->enviarARevision($version, $request->user());

        return back()->with('aviso', "La versión {$version->numero} está en revisión.");
    }

    public function aprobar(Request $request, Version $version): RedirectResponse
    {
        Gate::authorize('resolver', $version);

        $this->control->aprobar($version, $request->user());

        return back()->with('aviso', "La versión {$version->numero} ya es la vigente.");
    }

    public function devolver(Request $request, Version $version): RedirectResponse
    {
        Gate::authorize('resolver', $version);

        $datos = $request->validate(['motivo' => ['required', 'string', 'max:255']]);
        $this->control->devolver($version, $request->user(), $datos['motivo']);

        return back()->with('aviso', "La versión {$version->numero} volvió a borrador.");
    }

    public function descargar(Version $version): StreamedResponse
    {
        Gate::authorize('view', $version);
        abort_unless(Storage::exists($version->ruta), 404);

        return Storage::download($version->ruta, $version->nombreDeArchivo());
    }
}
