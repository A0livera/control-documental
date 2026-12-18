<x-layout titulo="Documentos">
    @if (auth()->user()->rol === App\Enums\Rol::Lector)
        @include('documentos.perfiles.lector')
    @else
        @if ($panel)
            @include('documentos.perfiles.'.auth()->user()->rol->value, $panel)
        @endif
        <div @class(['flex flex-wrap items-center justify-between gap-4', 'mt-14' => $panel])>
            @if ($panel)
                <h2 class="text-2xl font-extrabold sm:text-3xl">Todos los documentos</h2>
            @else
                <h1 class="text-3xl font-extrabold sm:text-4xl">Documentos</h1>
            @endif
            <a href="{{ route('documentos.create') }}" class="boton">Nuevo documento</a>
        </div>
        @include('documentos.perfiles.lista')
    @endif
</x-layout>
