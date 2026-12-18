<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CrearUsuario extends Command
{
    protected $signature = 'usuario:crear';

    protected $description = 'Crea una cuenta y le asigna un rol';

    public function handle(): int
    {
        $usuario = new User([
            'name' => text('Nombre', required: true, validate: ['name' => 'max:100']),
            'email' => text('Correo', required: true, validate: ['email' => 'email|max:150|unique:users']),
            'password' => password('Contraseña (mínimo 10 caracteres)', required: true, validate: ['password' => 'min:10']),
        ]);
        $usuario->rol = Rol::from(select('Rol', array_column(Rol::cases(), 'name', 'value')));
        $usuario->save();

        $this->info("Se creó la cuenta de {$usuario->name}.");

        return self::SUCCESS;
    }
}
