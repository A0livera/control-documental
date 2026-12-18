<section class="perfil-cabecera" aria-labelledby="titulo-mesa">
    <h1 id="titulo-mesa" class="text-3xl font-extrabold sm:text-5xl">Tu mesa de trabajo, {{ Str::before(auth()->user()->name, ' ') }}</h1>
    <p class="mt-3 text-marca-claro">
        @if ($borradores->isNotEmpty())
            <span class="solo-js">Arrastra un borrador a «En revisión» cuando esté listo, o usa su botón.</span>
        @else
            No tienes borradores pendientes.
        @endif
    </p>

    <div class="mt-7 grid items-stretch gap-4 text-tinta lg:grid-cols-3">
        <div class="columna">
            <h2 class="columna-titulo">Borradores <span>{{ $borradores->count() }}</span></h2>
            <ul class="mt-3 space-y-3">
                @foreach ($borradores as $version)
                    <li class="papel" data-arrastrable>
                        <p class="text-sm font-bold text-marca">{{ $version->documento->codigo }}, versión {{ $version->numero }}</p>
                        <a href="{{ route('documentos.show', $version->documento) }}" draggable="false" class="font-bold wrap-break-word hover:underline">{{ $version->documento->titulo }}</a>
                        {{-- Si lo último que pasó fue una devolución, su motivo es lo que toca corregir. --}}
                        @if ($version->documento->ultimoEvento?->comentario)
                            <p class="mt-2 border-l-4 border-sello pl-3 text-sm wrap-break-word"><span class="font-bold text-sello">Para corregir:</span> {{ $version->documento->ultimoEvento->comentario }}</p>
                        @endif
                        <form method="POST" action="{{ route('versiones.enviar', $version) }}" class="mt-3">
                            @csrf @method('PATCH')
                            <button class="boton-borde text-sm">Enviar a revisión</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('documentos.create') }}" class="mt-3 block rounded-lg border-2 border-dashed border-slate-400 px-4 py-4 text-center font-semibold text-marca transition hover:border-marca hover:bg-white">Nuevo documento</a>
        </div>

        <div class="columna" data-destino>
            <h2 class="columna-titulo">En revisión <span>{{ $enRevision->count() }}</span></h2>
            <ul class="mt-3 space-y-3">
                @forelse ($enRevision as $version)
                    <li class="papel relative">
                        <p class="text-sm font-bold text-marca">{{ $version->documento->codigo }}, versión {{ $version->numero }}</p>
                        <a href="{{ route('documentos.show', $version->documento) }}" class="font-bold wrap-break-word after:absolute after:inset-0 hover:underline">{{ $version->documento->titulo }}</a>
                        <p class="mt-1 text-sm text-slate-600">Enviado {{ $version->updated_at->diffForHumans(['options' => Carbon\CarbonInterface::JUST_NOW]) }}</p>
                    </li>
                @empty
                    <li class="px-2 py-4 text-slate-600">Nada en espera de aprobación.</li>
                @endforelse
            </ul>
        </div>

        <div class="columna">
            <h2 class="columna-titulo">Aprobados hace poco</h2>
            <ul class="mt-3 space-y-3">
                @forelse ($aprobadas as $version)
                    <li class="papel relative">
                        <p class="text-sm font-bold text-marca">{{ $version->documento->codigo }}, versión {{ $version->numero }}</p>
                        <a href="{{ route('documentos.show', $version->documento) }}" class="font-bold wrap-break-word after:absolute after:inset-0 hover:underline">{{ $version->documento->titulo }}</a>
                        <p class="mt-1 text-sm text-slate-600">Aprobado {{ $version->aprobada_en->diffForHumans(['options' => Carbon\CarbonInterface::JUST_NOW]) }}</p>
                    </li>
                @empty
                    <li class="px-2 py-4 text-slate-600">Aquí verás tus documentos cuando los aprueben.</li>
                @endforelse
            </ul>
        </div>
    </div>
</section>
