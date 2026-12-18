<?php

return [

    'required' => 'El campo :attribute es obligatorio.',
    'email' => 'Escribe un correo electrónico válido.',
    'date_format' => 'El campo :attribute no tiene un formato válido.',
    'enum' => 'El valor de :attribute no es válido.',
    'regex' => 'El formato de :attribute no es válido.',
    'string' => 'El campo :attribute debe ser texto.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'numeric' => 'El campo :attribute debe ser un número.',
    'decimal' => 'El campo :attribute admite hasta dos decimales.',
    'boolean' => 'El valor de :attribute no es válido.',
    'min' => [
        'numeric' => 'El campo :attribute debe ser :min o más.',
    ],
    'extensions' => 'El archivo debe ser de tipo :values.',
    'mimes' => 'El contenido del archivo no corresponde a :values.',
    'file' => 'Elige un archivo.',
    'uploaded' => 'No se pudo subir el archivo. Puede que sea demasiado grande.',
    'max' => [
        'file' => 'El archivo no puede pesar más de :max KB.',
        'numeric' => 'El campo :attribute debe ser :max o menos.',
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
    ],

    'custom' => [
        'archivo' => ['required' => 'Elige un archivo.'],
    ],

    'attributes' => [
        'titulo' => 'título',
        'area' => 'área',
        'email' => 'correo',
        'password' => 'contraseña',
    ],

];
