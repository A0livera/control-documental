@php use App\Enums\EstadoVersion; @endphp
<x-layout :titulo="$documento->codigo">
    <a href="{{ route('documentos.index') }}" class="font-semibold text-marca hover:underline">Volver a documentos</a>

    <p class="mt-6 text-slate-600"><span class="font-semibold text-tinta">{{ $documento->codigo }}</span>, {{ $documento->tipo->etiqueta() }}, {{ $documento->area }}</p>
    <h1 class="text-3xl font-extrabold wrap-break-word sm:text-4xl">{{ $documento->titulo }}</h1>

    <section class="tarjeta mt-8" aria-labelledby="titulo-vigente">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 id="titulo-vigente" class="text-xl font-bold">Versión vigente</h2>
            @if ($vigente)
                {{-- Al aprobar se vuelve aquí con un aviso: el sello cae en ese momento. --}}
                <span @class(['sello mr-2 mb-2', 'sello-cae' => session('aviso') && $vigente->aprobada_en->gt(now()->subMinute())]) aria-hidden="true">Vigente</span>
            @endif
        </div>
        @if ($vigente)
            <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p>Versión {{ $vigente->numero }}, aprobada el {{ $vigente->aprobada_en->format('d/m/Y') }} por {{ $vigente->aprobador->name }}.</p>
                    <p @class(['mt-1', 'font-medium text-red-700' => $documento->debeRevisarse(), 'text-slate-600' => ! $documento->debeRevisarse()])>
                        {{ $documento->debeRevisarse() ? 'Debió revisarse el' : 'Próxima revisión:' }} {{ $documento->revisar_en->format('d/m/Y') }}
                    </p>
                </div>
                <a href="{{ route('versiones.archivo', $vigente) }}" class="boton">Descargar {{ strtoupper($vigente->extension) }}</a>
            </div>
        @elseif ($documento->estaRetirado())
            <p class="mt-3">El documento se retiró el {{ $documento->retirado_en->format('d/m/Y') }} y ya no debe usarse.</p>
        @else
            <p class="mt-3 text-slate-600">Todavía no hay una versión aprobada.</p>
        @endif
    </section>

    @if ($abierta)
        <section class="tarjeta mt-6" aria-labelledby="titulo-abierta">
            <h2 id="titulo-abierta" class="text-xl font-bold">Versión {{ $abierta->numero }} en trabajo</h2>
            <x-pasos :etapa="$abierta->estado === EstadoVersion::Borrador ? 0 : 1" class="mt-4 max-w-xl" />
            <p class="mt-3 wrap-break-word">{{ $abierta->cambios }}</p>

            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('versiones.archivo', $abierta) }}" class="boton-borde">Descargar {{ strtoupper($abierta->extension) }}</a>
                @if ($abierta->estado === EstadoVersion::Borrador)
                    @can('update', $abierta)
                        <form method="POST" action="{{ route('versiones.enviar', $abierta) }}">
                            @csrf @method('PATCH')
                            <button class="boton">Enviar a revisión</button>
                        </form>
                    @endcan
                @elseif (auth()->user()->can('resolver', $abierta) && $abierta->autor_id !== auth()->id())
                    <form method="POST" action="{{ route('versiones.aprobar', $abierta) }}">
                        @csrf @method('PATCH')
                        <button class="boton">Aprobar</button>
                    </form>
                @endif
            </div>

            @if ($abierta->estado === EstadoVersion::Borrador)
                @can('update', $abierta)
                    <details class="mt-5" @if ($errors->hasAny('cambios', 'archivo')) open @endif>
                        <summary class="cursor-pointer font-semibold text-marca">Cambiar el archivo del borrador</summary>
                        <form method="POST" action="{{ route('versiones.update', $abierta) }}" enctype="multipart/form-data" class="mt-4 max-w-xl space-y-5">
                            @csrf @method('PUT')
                            <x-campo nombre="cambios" etiqueta="Qué cambió" :valor="$abierta->cambios" maxlength="255" />
                            <x-archivo />
                            <button class="boton">Guardar borrador</button>
                        </form>
                    </details>
                @endcan
            @else
                @can('resolver', $abierta)
                    @if ($abierta->autor_id === auth()->id())
                        <p class="mt-4 text-slate-600">La escribiste tú, así que debe aprobarla otra persona.</p>
                    @endif
                    <details class="mt-5" @error('motivo') open @enderror>
                        <summary class="cursor-pointer font-semibold text-marca">Devolver para corregir</summary>
                        <form method="POST" action="{{ route('versiones.devolver', $abierta) }}" class="mt-4 max-w-xl space-y-5">
                            @csrf @method('PATCH')
                            <x-campo nombre="motivo" etiqueta="Qué debe corregirse" maxlength="255" />
                            <button class="boton">Devolver</button>
                        </form>
                    </details>
                @else
                    <p class="mt-4 text-slate-600">Una persona con rol de aprobador debe revisarla.</p>
                @endcan
            @endif
        </section>
    @elseif (! $documento->estaRetirado())
        @can('update', $documento)
            <details class="tarjeta mt-6" @if ($errors->hasAny('cambios', 'archivo')) open @endif>
                <summary class="cursor-pointer font-semibold text-marca">Crear una versión nueva</summary>
                <form method="POST" action="{{ route('versiones.store', $documento) }}" enctype="multipart/form-data" class="mt-4 max-w-xl space-y-5">
                    @csrf
                    <x-campo nombre="cambios" etiqueta="Qué cambió" maxlength="255" />
                    <x-archivo />
                    <button class="boton">Crear borrador</button>
                </form>
            </details>
        @endcan
        @can('retirar', $documento)
            <details class="tarjeta mt-4" @error('motivo') open @enderror>
                <summary class="cursor-pointer font-semibold text-marca">Retirar el documento</summary>
                <form method="POST" action="{{ route('documentos.retirar', $documento) }}" class="mt-4 max-w-xl space-y-5">
                    @csrf @method('PATCH')
                    <p class="text-slate-600">Dejará de estar vigente y no admitirá versiones nuevas. No se puede deshacer, pero sus archivos se conservan.</p>
                    <x-campo nombre="motivo" etiqueta="Motivo" maxlength="255" />
                    <button class="boton">Retirar documento</button>
                </form>
            </details>
        @endcan
    @endif

    @if ($versiones->isNotEmpty())
        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[1.3fr_1fr]">
        <section class="tarjeta" aria-labelledby="titulo-versiones">
            <h2 id="titulo-versiones" class="text-xl font-bold">Todas las versiones</h2>
            <ul class="mt-3 divide-y divide-slate-200">
                @foreach ($versiones as $version)
                    <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-3">
                        <div class="min-w-0 flex-1 basis-64">
                            <p><span class="font-semibold">Versión {{ $version->numero }}</span> <x-estado :estado="$version->estado" /></p>
                            <p class="wrap-break-word text-slate-600">{{ $version->cambios }}. Por {{ $version->autor->name }}.</p>
                        </div>
                        <a href="{{ route('versiones.archivo', $version) }}" class="font-medium text-marca hover:underline">Descargar<span class="sr-only"> versión {{ $version->numero }}</span></a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="tarjeta" aria-labelledby="titulo-historial">
            <h2 id="titulo-historial" class="text-xl font-bold">Historial</h2>
            <ol class="mt-4 space-y-5 border-l-2 border-marca-claro">
                @foreach ($eventos as $evento)
                    <li class="relative pl-5 before:absolute before:top-1.5 before:-left-[7px] before:size-3 before:rounded-full before:bg-marca">
                        <time datetime="{{ $evento->created_at->toIso8601String() }}" class="text-sm text-slate-600">{{ $evento->created_at->format('d/m/Y H:i') }}</time>
                        <div class="wrap-break-word">
                            {{ $evento->accion }} <span class="text-slate-600">({{ $evento->usuario->name }})</span>
                            @if ($evento->comentario)
                                <p class="text-slate-600">«{{ $evento->comentario }}»</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
        </div>
    @endif
</x-layout>
