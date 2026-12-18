<?php

namespace App\Http\Controllers;

use App\Enums\EstadoVersion;
use App\Enums\Rol;
use App\Enums\TipoDocumento;
use App\Http\Requests\CrearDocumentoRequest;
use App\Models\Documento;
use App\Models\User;
use App\Models\Version;
use App\Services\ControlDocumental;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DocumentoController extends Controller
{
    public function index(Request $request): View
    {
        // Un parámetro repetido en la dirección llega como lista: se ignora.
        $texto = fn (string $clave): string => is_string($valor = $request->query($clave)) ? trim($valor) : '';
        $busqueda = $texto('q');
        $tipo = TipoDocumento::tryFrom($texto('tipo'));

        // Quien solo lee no ve el trabajo en curso, así que no necesita filtros.
        $filtros = $request->user()->rol->puedeRedactar() ? $this->filtros() : [];
        $filtro = $filtros[$texto('ver')] ?? null;

        return view('documentos.index', [
            // El espacio de trabajo solo acompaña a la lista completa, no a una búsqueda.
            'panel' => $busqueda === '' && ! $tipo && ! $filtro && ! $request->has('page') ? $this->panel($request->user()) : null,
            'busqueda' => $busqueda,
            'tipo' => $tipo,
            'filtro' => $filtro ? $texto('ver') : null,
            'total' => Documento::count(),
            'totales' => array_map(fn (array $f) => [$f[0], Documento::where($f[1])->count()], $filtros),
            'documentos' => Documento::visiblesPara($request->user())
                ->with(['vigente', 'abierta'])
                ->when($busqueda !== '', fn (Builder $c) => $c->whereAny(['codigo', 'titulo', 'area'], 'like', "%{$busqueda}%"))
                ->when($tipo, fn (Builder $c) => $c->where('tipo', $tipo))
                ->when($filtro, fn (Builder $c) => $c->where($filtro[1]))
                ->orderBy('codigo')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Documento::class);

        return view('documentos.create');
    }

    public function store(CrearDocumentoRequest $request, ControlDocumental $control): RedirectResponse
    {
        Gate::authorize('create', Documento::class);

        $documento = $control->crear($request->user(), $request->safe()->only(['tipo', 'titulo', 'area']), $request->file('archivo'));

        return redirect()->route('documentos.show', $documento)
            ->with('aviso', "Se creó {$documento->codigo} como borrador. Envíalo a revisión cuando esté listo.");
    }

    public function show(Request $request, Documento $documento): View
    {
        Gate::authorize('view', $documento);

        $redacta = $request->user()->rol->puedeRedactar();

        return view('documentos.show', [
            'documento' => $documento,
            'vigente' => $documento->vigente,
            'abierta' => $redacta ? $documento->abierta : null,
            'versiones' => $redacta ? $documento->versiones()->with(['autor', 'aprobador'])->get() : collect(),
            'eventos' => $redacta ? $documento->eventos()->with('usuario')->get() : collect(),
        ]);
    }

    public function retirar(Request $request, Documento $documento, ControlDocumental $control): RedirectResponse
    {
        Gate::authorize('retirar', $documento);

        $datos = $request->validate(['motivo' => ['required', 'string', 'max:255']]);
        $control->retirar($documento, $request->user(), $datos['motivo']);

        return back()->with('aviso', "{$documento->codigo} quedó retirado. Sus versiones se conservan.");
    }

    /**
     * Lo que cada perfil tiene pendiente al entrar.
     *
     * @return array<string, mixed>
     */
    private function panel(User $usuario): array
    {
        $versiones = fn (EstadoVersion $estado) => Version::with(['documento.ultimoEvento', 'autor'])->where('estado', $estado);

        return match ($usuario->rol) {
            Rol::Lector => [],
            Rol::Autor => [
                'borradores' => $versiones(EstadoVersion::Borrador)->whereBelongsTo($usuario, 'autor')->latest('updated_at')->get(),
                'enRevision' => $versiones(EstadoVersion::EnRevision)->whereBelongsTo($usuario, 'autor')->latest('updated_at')->get(),
                'aprobadas' => $versiones(EstadoVersion::Vigente)->whereBelongsTo($usuario, 'autor')->latest('aprobada_en')->limit(3)->get(),
            ],
            // Primero lo que lleva más tiempo esperando. Lo propio lo aprueba otra persona.
            Rol::Aprobador => [
                'pendientes' => $versiones(EstadoVersion::EnRevision)->whereNot('autor_id', $usuario->id)->oldest('updated_at')->get(),
            ],
        };
    }

    /** @return array<string, array{string, \Closure}> */
    private function filtros(): array
    {
        return [
            'vigentes' => ['Vigentes', fn (Builder $c) => $c->whereHas('vigente')],
            'borradores' => ['En borrador', fn (Builder $c) => $c->whereRelation('versiones', 'estado', EstadoVersion::Borrador)],
            'revision' => ['En revisión', fn (Builder $c) => $c->whereRelation('versiones', 'estado', EstadoVersion::EnRevision)],
            'vencidos' => ['Por actualizar', fn (Builder $c) => $c->porRevisar()],
            'retirados' => ['Retirados', fn (Builder $c) => $c->whereNotNull('retirado_en')],
        ];
    }
}
