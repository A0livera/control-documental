@php $extensiones = config('documental.extensiones'); @endphp
<div>
    <label for="archivo" class="font-medium">Archivo</label>
    <div class="zona" data-zona data-maximo="{{ config('documental.tamano_maximo_kb') }}">
        <input id="archivo" name="archivo" type="file" required accept=".{{ implode(',.', $extensiones) }}"
            aria-describedby="elegido-archivo ayuda-archivo @error('archivo') error-archivo @enderror">
        <p id="elegido-archivo" data-elegido aria-live="polite" class="solo-js font-semibold wrap-break-word text-marca">Arrastra el archivo aquí o haz clic para elegirlo</p>
        <p id="ayuda-archivo" class="mt-1 text-sm text-slate-600">
            {{ strtoupper(implode(', ', $extensiones)) }}. Máximo {{ round(config('documental.tamano_maximo_kb') / 1024, 1) }} MB.
        </p>
    </div>
    <x-error campo="archivo" />
</div>
