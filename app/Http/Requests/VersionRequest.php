<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VersionRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'cambios' => ['required', 'string', 'max:255'],
            'archivo' => self::reglasDeArchivo(),
        ];
    }

    /**
     * Comprueba la extensión y también el contenido real del archivo.
     *
     * @return array<int, string>
     */
    public static function reglasDeArchivo(): array
    {
        $extensiones = implode(',', config('documental.extensiones'));

        return ['required', 'file', "extensions:{$extensiones}", "mimes:{$extensiones}", 'max:'.config('documental.tamano_maximo_kb')];
    }
}
