<?php

namespace App\Enums;

enum TipoDocumento: string
{
    case Politica = 'politica';
    case Manual = 'manual';
    case Procedimiento = 'procedimiento';
    case Instructivo = 'instructivo';
    case Formato = 'formato';

    public function etiqueta(): string
    {
        return $this === self::Politica ? 'Política' : ucfirst($this->value);
    }

    /** Letras con las que empieza el código, por ejemplo PRO-001. */
    public function prefijo(): string
    {
        return strtoupper(substr($this->value, 0, 3));
    }
}
