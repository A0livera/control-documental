<?php

namespace App\Services;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

/** Una regla del control documental impide la acción. El mensaje es para la persona. */
class AccionNoPermitida extends RuntimeException
{
    public function render(): RedirectResponse
    {
        return back()->withInput()->withErrors(['accion' => $this->getMessage()]);
    }

    /** Es parte del uso normal: no se anota como error en el registro. */
    public function report(): void {}
}
