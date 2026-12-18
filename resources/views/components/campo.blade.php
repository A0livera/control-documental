@props(['nombre', 'etiqueta', 'tipo' => 'text', 'valor' => null])
<div>
    <label for="{{ $nombre }}" class="font-medium">{{ $etiqueta }}</label>
    <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo }}" required
        @if ($tipo !== 'password') value="{{ old($nombre, $valor) }}" @endif
        @error($nombre) aria-invalid="true" aria-describedby="error-{{ $nombre }}" @enderror
        {{ $attributes->class('campo') }}>
    <x-error :campo="$nombre" />
</div>
