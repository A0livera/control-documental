<?php

namespace App\Policies;

use App\Enums\EstadoVersion;
use App\Models\User;
use App\Models\Version;

class VersionPolicy
{
    /** Quien solo lee descarga únicamente la versión vigente. */
    public function view(User $usuario, Version $version): bool
    {
        return $usuario->rol->puedeRedactar() || $version->estado === EstadoVersion::Vigente;
    }

    public function update(User $usuario, Version $version): bool
    {
        return $usuario->rol->puedeRedactar() && $version->autor_id === $usuario->id;
    }

    /** Aprobar o devolver. */
    public function resolver(User $usuario, Version $version): bool
    {
        return $usuario->rol->puedeAprobar();
    }
}
