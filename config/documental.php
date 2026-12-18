<?php

return [

    // Tipos de archivo admitidos y tamaño máximo en KB. PHP también limita las
    // subidas: si aumentas este valor, ajusta upload_max_filesize en php.ini.
    'extensiones' => ['pdf', 'docx', 'xlsx'],
    'tamano_maximo_kb' => (int) env('DOCUMENTAL_TAMANO_MAXIMO_KB', 2048),

    // Cada cuántos meses conviene revisar un documento aprobado.
    'meses_vigencia' => (int) env('DOCUMENTAL_MESES_VIGENCIA', 12),

    // Sitio público de prueba: carga datos ficticios, avisa a los visitantes y
    // cambia cualquier archivo subido por uno de ejemplo.
    'demostracion' => (bool) env('DOCUMENTAL_DEMOSTRACION', false),

    // WhatsApp que se ofrece en la portada, con el código del país y sin signos.
    // Vacío, no se muestra.
    'whatsapp' => env('DOCUMENTAL_WHATSAPP', '50497043826'),

    // Perfil de LinkedIn que se ofrece en la portada. Vacío, no se muestra.
    'linkedin' => env('DOCUMENTAL_LINKEDIN', 'https://www.linkedin.com/in/anaoliveragarcia'),

];
