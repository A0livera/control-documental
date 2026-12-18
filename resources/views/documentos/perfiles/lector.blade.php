<form method="GET" action="{{ route('documentos.index') }}" data-buscador role="search" class="perfil-cabecera">
    <h1 class="text-3xl font-extrabold sm:text-5xl">Hola, {{ Str::before(auth()->user()->name, ' ') }}. ¿Qué documento necesitas?</h1>
    <p class="mt-3 text-marca-claro">Todo lo que ves aquí está aprobado y vigente.</p>

    <div class="mt-7 flex flex-wrap gap-3">
        <label for="q" class="sr-only">Buscar</label>
        <input id="q" name="q" type="search" value="{{ $busqueda }}" placeholder="Escribe un código, título o área" autocomplete="off"
            class="min-w-0 flex-1 basis-64 rounded-xl bg-white px-5 py-4 text-lg text-tinta placeholder:text-slate-500">
        <button class="boton-claro px-7!">Buscar</button>
    </div>

    <fieldset class="mt-5 flex flex-wrap gap-2">
        <legend class="sr-only">Tipo de documento</legend>
        @foreach ([null, ...App\Enums\TipoDocumento::cases()] as $opcion)
            <label class="ficha-tipo">
                <input type="radio" name="tipo" value="{{ $opcion?->value }}" class="sr-only" @checked($tipo === $opcion)>
                {{ $opcion?->etiqueta() ?? 'Todos' }}
            </label>
        @endforeach
    </fieldset>
</form>

<div id="resultados" class="mt-10">
    <p id="total" role="status" class="text-slate-700">{{ $documentos->total() === 1 ? '1 documento' : $documentos->total().' documentos' }}</p>

    <div id="lista">
        @if ($documentos->isEmpty())
            <p class="tarjeta mt-3">No hay documentos que coincidan. Prueba con otra palabra o elige «Todos».</p>
        @endif
        <ul class="mt-5 grid grid-cols-1 gap-x-8 gap-y-10 min-[26rem]:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($documentos as $documento)
                <li class="estante aparece" style="animation-delay: {{ min($loop->index, 8) * 45 }}ms">
                    <a href="{{ route('documentos.show', $documento) }}" class="block">
                        <x-hoja :codigo="$documento->codigo" :nombre="$documento->titulo" :area="$documento->area" :version="$documento->vigente->numero" sello="Vigente" />
                    </a>
                    <a href="{{ route('versiones.archivo', $documento->vigente) }}" class="boton mt-4 w-full">
                        Descargar {{ strtoupper($documento->vigente->extension) }}<span class="sr-only"> de {{ $documento->titulo }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $documentos->links() }}</div>
    </div>
</div>
