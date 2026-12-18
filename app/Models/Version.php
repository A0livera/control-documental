<?php

namespace App\Models;

use App\Enums\EstadoVersion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['numero', 'estado', 'cambios', 'ruta', 'extension', 'tamano', 'huella', 'autor_id', 'aprobador_id', 'aprobada_en'])]
class Version extends Model
{
    protected $table = 'versiones';

    protected function casts(): array
    {
        return [
            'estado' => EstadoVersion::class,
            'aprobada_en' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Documento, $this> */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    /** @return BelongsTo<User, $this> */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function aprobador(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** El nombre de descarga identifica siempre el documento y su versión. */
    public function nombreDeArchivo(): string
    {
        return "{$this->documento->codigo}-v{$this->numero}.{$this->extension}";
    }
}
