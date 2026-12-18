@props(['titulo', 'portada' => false])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} | {{ config('app.name') }}</title>
    @if ($portada)
        <meta name="description" content="Control documental sencillo: cada documento tiene una sola versión vigente, aprobada por otra persona y con su historial.">
    @endif
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', $portada ? 'resources/js/inicio.js' : 'resources/js/app.js'])
</head>
<body @if (! $portada && auth()->check()) data-perfil="{{ auth()->user()->rol->value }}" @endif class="flex min-h-screen flex-col bg-mesa text-tinta antialiased">
    @if (config('documental.demostracion'))
        <p class="bg-amber-100 px-5 py-2.5 text-center text-sm font-medium text-amber-900">
            Demostración pública: no escribas datos reales. Los archivos que subas se cambian por uno de ejemplo.
        </p>
    @endif
    <header class="bg-marca-oscuro text-white">
        <nav class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-4" aria-label="Principal">
            <a href="{{ auth()->check() ? route('documentos.index') : route('inicio') }}" class="text-lg font-bold">{{ config('app.name') }}</a>

            @auth
                <div class="flex items-center gap-5">
                    @if ($portada)
                        <a href="{{ route('documentos.index') }}" class="font-medium hover:underline">Ver documentos</a>
                    @else
                        <span class="text-marca-claro">{{ auth()->user()->name }} ({{ auth()->user()->rol->etiqueta() }})</span>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="cursor-pointer font-medium hover:underline">Cerrar sesión</button>
                    </form>
                </div>
            @else
                <a href="{{ route('login') }}" class="font-medium hover:underline">Iniciar sesión</a>
            @endauth
        </nav>
    </header>

    @if ($portada)
        <main class="flex-1">{{ $slot }}</main>
    @else
        <main class="mx-auto w-full max-w-6xl flex-1 px-5 py-10">
            @if (session('aviso'))
                <p role="status" class="aparece mb-8 rounded-lg bg-emerald-100 px-4 py-3 font-medium text-emerald-900">{{ session('aviso') }}</p>
            @endif
            @error('accion')
                <p role="alert" class="aparece mb-8 rounded-lg bg-red-100 px-4 py-3 font-medium text-red-900">{{ $message }}</p>
            @enderror

            {{ $slot }}
        </main>
    @endif
</body>
</html>
