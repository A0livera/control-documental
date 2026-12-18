<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CuentasTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_es_publica_y_lleva_a_donde_toca(): void
    {
        $this->get('/')->assertOk()->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="https://wa.me/'.config('documental.whatsapp').'?text=', false)
            ->assertSee('href="'.config('documental.linkedin').'"', false);

        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee('Ver documentos');
    }

    public function test_iniciar_y_cerrar_sesion(): void
    {
        $usuario = User::factory()->create();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'incorrecta'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertRedirect('/documentos');
        $this->assertAuthenticatedAs($usuario);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_el_comando_crea_una_cuenta_con_su_rol(): void
    {
        $this->artisan('usuario:crear')
            ->expectsQuestion('Nombre', 'Ana')
            ->expectsQuestion('Correo', 'ana@example.com')
            ->expectsQuestion('Contraseña (mínimo 10 caracteres)', 'una-clave-larga')
            ->expectsQuestion('Rol', 'aprobador')
            ->assertSuccessful();

        $this->assertSame(Rol::Aprobador, User::firstWhere('email', 'ana@example.com')->rol);
    }
}
