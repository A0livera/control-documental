<?php

namespace App\Policies;

use App\Models\Documento;
use App\Models\User;

class DocumentoPolicy
{
    public function view(User $usuario, Documento $documento): bool
    {
        return $usuario->rol->puedeRedactar() || $documento->vigente()->exists();
    }

    public function create(User $usuario): bool
    {
        return $usuario->rol->puedeRedactar();
    }

    public function update(User $usuario, Documento $documento): bool
    {
        return $usuario->rol->puedeRedactar();
    }

    public function retirar(User $usuario, Documento $documento): bool
    {
        return $usuario->rol->puedeAprobar();
    }
}
