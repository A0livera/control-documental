<x-layout titulo="Nuevo documento">
    <h1 class="text-3xl font-extrabold sm:text-4xl">Nuevo documento</h1>
    <p class="mt-3 text-slate-700">El código se asigna solo, según el tipo. El documento empieza como borrador.</p>

    <div class="mt-8 grid items-start gap-12 lg:grid-cols-[1fr_20rem]">
        <form method="POST" action="{{ route('documentos.store') }}" enctype="multipart/form-data" class="tarjeta space-y-5">
            @csrf
            <div>
                <label for="tipo" class="font-medium">Tipo</label>
                <select id="tipo" name="tipo" required class="campo">
                    <option value="">Elige un tipo</option>
                    @foreach (App\Enums\TipoDocumento::cases() as $opcion)
                        <option value="{{ $opcion->value }}" data-codigo="{{ $opcion->etiqueta() }} ({{ $opcion->prefijo() }})" @selected(old('tipo') === $opcion->value)>{{ $opcion->etiqueta() }} ({{ $opcion->prefijo() }})</option>
                    @endforeach
                </select>
                <x-error campo="tipo" />
            </div>
            <x-campo nombre="titulo" etiqueta="Título" maxlength="150" />
            <x-campo nombre="area" etiqueta="Área responsable" maxlength="80" />
            <x-archivo />
            <div class="flex flex-wrap gap-3">
                <button class="boton">Crear borrador</button>
                <a href="{{ route('documentos.index') }}" class="boton-borde">Cancelar</a>
            </div>
        </form>

        <div class="solo-js hidden lg:block" aria-hidden="true">
            <x-hoja>
                <x-slot:codigo><span data-refleja="tipo">Tipo</span></x-slot>
                <x-slot:nombre><span data-refleja="titulo">Título del documento</span></x-slot>
                <x-slot:area><span data-refleja="area">Área responsable</span></x-slot>
            </x-hoja>
        </div>
    </div>
</x-layout>
