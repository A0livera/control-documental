@props(['estado'])
@php
    $color = match ($estado) {
        App\Enums\EstadoVersion::Vigente => 'bg-emerald-100 text-emerald-900',
        App\Enums\EstadoVersion::EnRevision => 'bg-amber-100 text-amber-900',
        App\Enums\EstadoVersion::Borrador => 'bg-sky-100 text-sky-900',
        default => 'bg-slate-200 text-slate-800',
    };
@endphp
<span {{ $attributes->class("inline-block whitespace-nowrap rounded px-2 py-0.5 text-sm font-medium {$color}") }}>{{ $estado->etiqueta() }}</span>
