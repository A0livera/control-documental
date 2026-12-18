@props(['numero', 'mensaje'])
<a href="https://wa.me/{{ $numero }}?text={{ rawurlencode($mensaje) }}" target="_blank" rel="noopener" {{ $attributes }}>
    <svg class="mr-2.5 size-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M3 21l1.6-4.8A9 9 0 1 1 8 19.5z" />
        <path d="M9.2 8.2c-.5 3.4 3.200 7 6.600 6.600l.3-1.700-2.100-1-1 .9c-1-.5-1.700-1.200-2.200-2.200l.9-1-1-2.100z" fill="currentColor" stroke="none" />
    </svg>
    Escríbeme por WhatsApp<span class="sr-only"> (se abre en otra pestaña)</span>
</a>
