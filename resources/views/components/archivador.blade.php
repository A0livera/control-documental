{{-- Fondo decorativo: columnas de documentos que se desplazan despacio. --}}
@php
    $hojas = [
        ['PRO-001', 'Procedimiento de compras', 'Administración', 'Vigente', 'rojo'],
        ['MAN-001', 'Manual de bienvenida', 'Recursos Humanos', 'Vigente', 'rojo'],
        ['POL-001', 'Política de seguridad', 'Tecnología', 'En revisión', 'ambar'],
        ['FOR-001', 'Solicitud de vacaciones', 'Recursos Humanos', 'Vigente', 'rojo'],
        ['INS-002', 'Uso del escáner', 'Archivo', 'Borrador', 'gris'],
        ['PRO-002', 'Respaldo de bases de datos', 'Tecnología', 'Vigente', 'rojo'],
        ['MAN-002', 'Atención al cliente', 'Ventas', 'Reemplazada', 'gris'],
    ];
@endphp
<div class="archivador" data-archivador aria-hidden="true">
    <div class="archivador-columnas">
        @for ($columna = 0; $columna < 7; $columna++)
            <div class="archivador-columna">
                {{-- La serie va dos veces para que el recorrido no tenga cortes. --}}
                @for ($i = 0; $i < 8; $i++)
                    @php [$codigo, $nombre, $area, $sello, $tono] = $hojas[($columna * 3 + $i % 4) % count($hojas)]; @endphp
                    <x-hoja :codigo="$codigo" :nombre="$nombre" :area="$area" :version="1 + ($columna + $i % 4) % 3" :sello="$sello" :tono="$tono" />
                @endfor
            </div>
        @endfor
    </div>
</div>
