<x-layout titulo="Iniciar sesión">
    <x-archivador />
    <div class="tarjeta aparece mx-auto max-w-md shadow-2xl sm:mt-6 sm:p-8">
        <h1 class="text-3xl font-extrabold">Iniciar sesión</h1>
        @if (config('documental.demostracion'))
            <p class="mt-3 text-slate-700">Elige una cuenta de ejemplo. La contraseña de todas es <strong>password</strong>.</p>
            <div class="mt-4 space-y-2">
                @foreach (['autor' => 'Crea documentos', 'aprobador' => 'Los aprueba', 'lector' => 'Consulta los vigentes'] as $cuenta => $hace)
                    <button type="button" data-cuenta="{{ $cuenta }}@example.com" class="boton-borde w-full flex-wrap justify-between! gap-x-3 text-left">
                        <span class="font-semibold">{{ $cuenta }}@example.com</span> <span class="text-sm text-slate-600">{{ $hace }}</span>
                    </button>
                @endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
            @csrf
            <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" autocomplete="username" />
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="current-password" />
            <button id="entrar" class="boton w-full">Entrar</button>
        </form>
    </div>
</x-layout>
