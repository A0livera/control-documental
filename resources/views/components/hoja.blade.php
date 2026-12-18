@props(['codigo', 'nombre', 'area', 'version' => 1, 'sello' => null, 'tono' => 'rojo'])
<div {{ $attributes->class('hoja') }}>
    <p class="text-sm font-bold text-marca">{{ $codigo }}</p>
    <p class="hoja-nombre mt-2 leading-tight font-bold wrap-break-word">{{ $nombre }}</p>
    <p class="mt-1 text-sm text-slate-600 wrap-break-word">{{ $area }}</p>
    <div class="hoja-texto"></div>
    <p class="text-sm text-slate-600">Versión <span data-version>{{ $version }}</span></p>
    @if ($sello)
        <span class="sello" data-tono="{{ $tono }}">{{ $sello }}</span>
    @endif
</div>
