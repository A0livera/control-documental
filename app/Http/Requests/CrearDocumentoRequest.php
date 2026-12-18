<?php

namespace App\Http\Requests;

use App\Enums\TipoDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrearDocumentoRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoDocumento::class)],
            'titulo' => ['required', 'string', 'max:150'],
            'area' => ['required', 'string', 'max:80'],
            'archivo' => VersionRequest::reglasDeArchivo(),
        ];
    }
}
