@php
    $entrar = auth()->check() ? route('documentos.index') : route('login');
    $llamada = match (true) {
        auth()->check() => 'Ver documentos',
        config('documental.demostracion') => 'Probar con una cuenta de ejemplo',
        default => 'Iniciar sesión',
    };
    $filas = [
        ['lector autor aprobador', 'PRO-001', 'Procedimiento de compras', 'Vigente', App\Enums\EstadoVersion::Vigente],
        ['lector autor aprobador', 'MAN-001', 'Manual de bienvenida', 'Vigente', App\Enums\EstadoVersion::Vigente],
        ['autor aprobador', 'PRO-002', 'Respaldo de bases de datos', 'En revisión', App\Enums\EstadoVersion::EnRevision],
        ['autor aprobador', 'INS-002', 'Uso del escáner', 'Borrador', App\Enums\EstadoVersion::Borrador],
    ];
@endphp
<x-layout titulo="Una sola versión vigente" portada>
    <section class="overflow-hidden bg-marca-oscuro text-white">
        <div id="demo" class="mx-auto grid max-w-6xl gap-x-16 gap-y-8 px-5 pt-10 pb-16 lg:grid-cols-[1.15fr_1fr] lg:pt-16 lg:pb-24">
            <div class="max-lg:-order-2">
                <h1 class="text-4xl leading-[1.05] font-extrabold sm:text-6xl">Que nadie vuelva a usar el documento equivocado</h1>
                <p class="mt-6 max-w-xl text-lg text-marca-claro">
                    Guarda tus procedimientos, manuales y formatos en un solo lugar. Siempre hay una única versión vigente, y se sabe quién la aprobó.
                </p>
                <a href="{{ $entrar }}" class="boton-claro mt-8">{{ $llamada }}</a>
            </div>
            <div class="solo-js max-w-xl lg:col-start-1">
                <div class="rounded-xl bg-white p-5 text-tinta sm:p-6">
                    <h2 class="text-lg font-bold">Pruébalo: lleva este documento hasta vigente</h2>
                    <x-pasos :etapa="0" class="mt-4" />
                    <p data-explicacion aria-live="polite" class="mt-4 min-h-12"></p>
                    <button type="button" data-avanzar class="boton mt-4 w-full sm:w-auto sm:min-w-56">Enviar a revisión</button>
                </div>
            </div>
            <div class="escena mx-auto w-full max-w-44 translate-x-3 py-3 max-lg:-order-1 sm:max-w-64 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:max-w-88 lg:self-center" aria-hidden="true">
                <div class="pila">
                    <x-hoja class="hoja-atras" codigo="PRO-001" nombre="Procedimiento de compras" area="Administración" :version="1" sello="Reemplazada" />
                    <x-hoja class="hoja-delante" codigo="PRO-001" nombre="Procedimiento de compras" area="Administración" :version="2" sello="Vigente" />
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto grid max-w-6xl gap-x-16 gap-y-8 px-5 py-20 lg:grid-cols-2" aria-labelledby="titulo-cual">
        <div>
            <h2 id="titulo-cual" class="text-3xl font-extrabold sm:text-4xl">¿Cuál de estos es el bueno?</h2>
            <p class="mt-4 max-w-md text-lg text-slate-700">Así suele verse una carpeta compartida. <span id="pista" class="solo-js">Elige el que usarías hoy.</span></p>
            <div id="respuesta" hidden tabindex="-1" class="aparece tarjeta mt-8 outline-none">
                <p>Elegiste «<span id="elegido" class="wrap-break-word"></span>». Puede que aciertes, pero el nombre no dice si alguien lo aprobó.</p>
                <p class="mt-4 font-semibold">Aquí verías solo esto:</p>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-l-4 border-marca pl-4">
                    <p><span class="font-bold text-marca">PRO-001</span><br>Procedimiento de compras, versión 3</p>
                    <x-estado :estado="App\Enums\EstadoVersion::Vigente" />
                </div>
            </div>
        </div>
        <ul id="nombres" class="space-y-3">
            @foreach (['Compras_final.docx', 'Compras_final_v2.docx', 'Compras_final_AHORA SÍ.docx', 'Copia de Compras_final_v2 (1).docx', 'Compras 2024 usar este.docx'] as $nombre)
                <li><button type="button" class="nombre">{{ $nombre }}</button></li>
            @endforeach
        </ul>
    </section>

    <section class="bg-white py-20" aria-labelledby="titulo-roles">
        <div class="mx-auto max-w-6xl px-5">
            <h2 id="titulo-roles" class="text-3xl font-extrabold sm:text-4xl">Cada persona ve lo que necesita</h2>
            <p class="mt-4 max-w-2xl text-lg text-slate-700">El trabajo a medias no confunde a nadie: quien consulta solo encuentra lo aprobado.</p>

            <div class="mt-8 grid gap-6 lg:grid-cols-[18rem_1fr]">
                <div class="solo-js flex flex-wrap gap-2 lg:flex-col" role="group" aria-label="Ver la lista como">
                    @foreach (['lector' => 'Quien consulta', 'autor' => 'Quien redacta', 'aprobador' => 'Quien aprueba'] as $rol => $nombre)
                        <button type="button" data-rol="{{ $rol }}" aria-pressed="false"
                            class="cursor-pointer rounded-lg px-4 py-3 text-left font-semibold ring-1 ring-slate-300 transition hover:ring-marca aria-pressed:bg-marca aria-pressed:text-white aria-pressed:ring-marca">{{ $nombre }}</button>
                    @endforeach
                </div>
                <div class="rounded-xl bg-mesa p-5 sm:p-6 lg:min-h-80">
                    <p data-para="lector" class="font-medium">Encuentra el documento aprobado y lo descarga.</p>
                    <p data-para="autor" class="font-medium">Crea documentos, sube versiones nuevas y las envía a revisión.</p>
                    <p data-para="aprobador" class="font-medium">Aprueba o devuelve con un comentario lo que escribieron otros.</p>
                    <ul class="mt-4 space-y-2">
                        @foreach ($filas as [$para, $codigo, $nombre, $texto, $estado])
                            <li data-para="{{ $para }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-lg bg-white px-4 py-3">
                                <span><span class="font-bold text-marca">{{ $codigo }}</span> {{ $nombre }}</span>
                                <x-estado :estado="$estado" />
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-5 py-20" aria-labelledby="titulo-orden">
        <h2 id="titulo-orden" class="text-3xl font-extrabold sm:text-4xl">El orden se mantiene solo</h2>
        <dl class="mt-10 grid gap-x-12 gap-y-8 sm:grid-cols-2">
            @foreach ([
                'Códigos automáticos' => 'Cada documento recibe el suyo según el tipo, como PRO-001 o MAN-001.',
                'Historial completo' => 'Queda anotado quién creó, devolvió, aprobó o retiró cada documento, y cuándo.',
                'Aviso de revisión' => 'Un año después de la aprobación, la lista señala que toca actualizarlo.',
                'Nada se pierde' => 'Las versiones anteriores y los documentos retirados se conservan.',
            ] as $termino => $detalle)
                <div class="border-t-4 border-marca pt-4">
                    <dt class="text-xl font-bold">{{ $termino }}</dt>
                    <dd class="mt-2 text-slate-700">{{ $detalle }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="bg-marca-oscuro px-5 py-20 text-center text-white">
        <h2 class="mx-auto max-w-2xl text-3xl font-extrabold sm:text-5xl">Empieza por el documento que más se consulta</h2>
        <a href="{{ $entrar }}" class="boton-claro mt-8">{{ $llamada }}</a>
        @if (config('documental.whatsapp'))
            <p class="mx-auto mt-14 max-w-xl text-lg text-marca-claro">¿Quieres algo así para tu empresa?</p>
            <x-whatsapp :numero="config('documental.whatsapp')" mensaje="Hola, Ana. Vi tu sistema de control documental y quiero algo así para mi empresa." class="mt-4 inline-flex min-h-11 items-center justify-center rounded-lg border border-white/50 px-5 py-2.5 font-semibold text-white transition hover:border-white hover:bg-white/10 active:translate-y-px [&_svg]:text-[#4be38a]" />
        @endif
        @if (config('documental.linkedin'))
            <p class="mt-5 text-marca-claro">
                También estoy en
                <a href="{{ config('documental.linkedin') }}" target="_blank" rel="noopener" class="font-semibold text-white underline underline-offset-4 hover:decoration-2">LinkedIn<span class="sr-only"> (se abre en otra pestaña)</span></a>
            </p>
        @endif
    </section>
</x-layout>
