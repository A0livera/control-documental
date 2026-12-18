<?php

namespace App\Enums;

enum EstadoVersion: string
{
    case Borrador = 'borrador';
    case EnRevision = 'en_revision';
    case Vigente = 'vigente';
    case Reemplazada = 'reemplazada';
    case Obsoleta = 'obsoleta';

    /** Versiones en las que todavía se trabaja. Solo puede haber una por documento. */
    public const ABIERTAS = [self::Borrador, self::EnRevision];

    public function etiqueta(): string
    {
        return $this === self::EnRevision ? 'En revisión' : ucfirst($this->value);
    }
}
