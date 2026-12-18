@props(['etapa'])
<ol {{ $attributes->class('flex gap-2') }}>
    @foreach (['Borrador', 'En revisión', 'Vigente'] as $i => $nombre)
        <li class="paso" @if ($i <= $etapa) data-hecho @endif @if ($i === $etapa) aria-current="step" @endif>{{ $nombre }}</li>
    @endforeach
</ol>
