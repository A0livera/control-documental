@php $primera = $pendientes->first(); @endphp
<section class="perfil-cabecera" aria-labelledby="titulo-bandeja">
    @if ($primera)
        <div class="grid items-center gap-x-14 gap-y-8 lg:grid-cols-[1fr_20rem]">
            <div>
                <h1 id="titulo-bandeja" class="text-3xl font-extrabold sm:text-5xl">
                    {{ Str::before(auth()->user()->name, ' ') }}, {{ $pendientes->count() === 1 ? 'hay 1 documento por revisar' : "hay {$pendientes->count()} documentos por revisar" }}
                </h1>

                <div class="mt-7 rounded-xl bg-white p-5 text-tinta sm:p-6">
                    <p class="font-bold text-marca">{{ $primera->documento->codigo }}, versión {{ $primera->numero }}</p>
                    <h2 class="text-2xl font-bold wrap-break-word"><a href="{{ route('documentos.show', $primera->documento) }}" class="hover:underline">{{ $primera->documento->titulo }}</a></h2>
                    <p class="mt-2 wrap-break-word">{{ $primera->cambios }}</p>
                    <p class="mt-1 text-sm text-slate-600">De {{ $primera->autor->name }}, enviado {{ $primera->updated_at->diffForHumans(['options' => Carbon\CarbonInterface::JUST_NOW]) }}.</p>

                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('versiones.archivo', $primera) }}" class="boton-borde">Leer el {{ strtoupper($primera->extension) }}</a>
                        <form method="POST" action="{{ route('versiones.aprobar', $primera) }}" data-sella>
                            @csrf @method('PATCH')
                            <button class="boton">Aprobar</button>
                        </form>
                    </div>
                    <details class="mt-5" @error('motivo') open @enderror>
                        <summary class="cursor-pointer font-semibold text-marca">Devolver para corregir</summary>
                        <form method="POST" action="{{ route('versiones.devolver', $primera) }}" class="mt-4 space-y-4">
                            @csrf @method('PATCH')
                            <x-campo nombre="motivo" etiqueta="Qué debe corregirse" maxlength="255" />
                            <button class="boton">Devolver</button>
                        </form>
                    </details>
                </div>

                @if ($pendientes->count() > 1)
                    <h2 class="mt-7 text-lg font-bold">Después</h2>
                    <ul class="mt-2 space-y-1">
                        @foreach ($pendientes->skip(1)->take(4) as $version)
                            <li><a href="{{ route('documentos.show', $version->documento) }}" class="hover:underline"><span class="font-bold">{{ $version->documento->codigo }}</span> {{ $version->documento->titulo }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="bandeja mx-auto w-full max-w-44 sm:max-w-64 max-lg:-order-1 lg:max-w-none" aria-hidden="true">
                @foreach ($pendientes->take(3)->reverse() as $version)
                    <x-hoja :codigo="$version->documento->codigo" :nombre="$version->documento->titulo" :area="$version->documento->area" :version="$version->numero" sello="En revisión" tono="ambar" />
                @endforeach
            </div>
        </div>
    @else
        <h1 id="titulo-bandeja" class="text-3xl font-extrabold sm:text-5xl">Todo revisado, {{ Str::before(auth()->user()->name, ' ') }}</h1>
        <p class="mt-3 text-marca-claro">No hay documentos esperando tu aprobación. Cuando alguien envíe uno, aparecerá aquí.</p>
    @endif
</section>
