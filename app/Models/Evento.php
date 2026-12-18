<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Línea del historial. Se escribe una vez y no se modifica. */
#[Fillable(['user_id', 'accion', 'comentario'])]
class Evento extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
