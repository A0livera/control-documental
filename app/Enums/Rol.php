<?php

namespace App\Enums;

enum Rol: string
{
    case Lector = 'lector';
    case Autor = 'autor';
    case Aprobador = 'aprobador';

    public function etiqueta(): string
    {
        return ucfirst($this->value);
    }

    public function puedeRedactar(): bool
    {
        return $this !== self::Lector;
    }

    public function puedeAprobar(): bool
    {
        return $this === self::Aprobador;
    }
}
