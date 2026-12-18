<x-layout titulo="Documentos">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-extrabold sm:text-4xl">Documentos</h1>
        @can('create', App\Models\Documento::class)
            <a href="{{ route('documentos.create') }}" class="boton">Nuevo documento</a>
        @endcan
    </div>

    @if ($totales)
        <nav class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6" aria-label="Filtrar por estado">
            @foreach (['' => ['Todos', $total], ...$totales] as $clave => [$etiqueta, $cantidad])
                <a href="{{ route('documentos.index', $clave ? ['ver' => $clave] : []) }}" @if ((string) $filtro === $clave) aria-current="page" @endif
                    class="group rounded-xl bg-white px-4 py-3 shadow-sm ring-1 ring-slate-200 transition hover:-translate-y-0.5 hover:ring-marca aria-[current]:bg-marca aria-[current]:text-white aria-[current]:ring-marca">
                    <span @class(['block text-3xl font-extrabold tabular-nums', 'text-sello group-aria-[current]:text-white' => $clave === 'vencidos' && $cantidad > 0])>{{ $cantidad }}</span>
                    <span class="text-sm font-medium">{{ $etiqueta }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <form method="GET" action="{{ route('documentos.index') }}" data-buscador role="search" class="tarjeta mt-6 grid items-end gap-4 sm:grid-cols-[1fr_14rem_auto]">
        @if ($filtro)
            <input type="hidden" name="ver" value="{{ $filtro }}">
        @endif
        <div>
            <label for="q" class="font-medium">Buscar</label>
            <input id="q" name="q" type="search" value="{{ $busqueda }}" placeholder="Código, título o área" autocomplete="off" class="campo">
        </div>
        <div>
            <label for="tipo" class="font-medium">Tipo</label>
            <select id="tipo" name="tipo" class="campo">
                <option value="">Todos</option>
                @foreach (App\Enums\TipoDocumento::cases() as $opcion)
                    <option value="{{ $opcion->value }}" @selected($tipo === $opcion)>{{ $opcion->etiqueta() }}</option>
                @endforeach
            </select>
        </div>
        <button class="boton">Buscar</button>
    </form>

    <div id="resultados" class="mt-8">
        <p id="total" role="status" class="text-slate-700">{{ $documentos->total() === 1 ? '1 documento' : $documentos->total().' documentos' }}</p>

        <div id="lista">
            @if ($documentos->isEmpty())
                <p class="tarjeta mt-3">No hay documentos que coincidan. Prueba con otra palabra o quita los filtros.</p>
            @endif
            <ul class="mt-3 space-y-2">
                @foreach ($documentos as $documento)
                    <li class="relative flex flex-wrap items-center gap-x-6 gap-y-2 rounded-xl bg-white px-4 py-4 shadow-sm ring-1 ring-slate-200 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-marca sm:px-5">
                        <span class="w-20 font-extrabold text-marca">{{ $documento->codigo }}</span>
                        <div class="min-w-0 flex-1 basis-56">
                            <a href="{{ route('documentos.show', $documento) }}" class="text-lg font-bold wrap-break-word after:absolute after:inset-0 after:rounded-xl">{{ $documento->titulo }}</a>
                            <p class="text-sm text-slate-600">{{ $documento->area }}</p>
                            @if (auth()->user()->rol->puedeRedactar() && $documento->debeRevisarse())
                                <p class="text-sm font-semibold text-sello">Debió revisarse el {{ $documento->revisar_en->format('d/m/Y') }}</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm text-slate-600">
                            @if ($documento->vigente)
                                <span>v{{ $documento->vigente->numero }} <x-estado :estado="$documento->vigente->estado" /></span>
                            @endif
                            @if ($documento->abierta && auth()->user()->rol->puedeRedactar())
                                <span>v{{ $documento->abierta->numero }} <x-estado :estado="$documento->abierta->estado" /></span>
                            @endif
                            @if ($documento->estaRetirado())
                                <x-estado :estado="App\Enums\EstadoVersion::Obsoleta" />
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $documentos->links() }}</div>
        </div>
    </div>
</x-layout>
