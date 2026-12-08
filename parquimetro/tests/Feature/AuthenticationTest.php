<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_pages_and_rejected_by_data_endpoints(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->getJson('/operadores/datos')
            ->assertUnauthorized();

        $this->postJson('/movimientos', [])
            ->assertUnauthorized();
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'correct-horse-battery-staple',
        ]);

        $this->get('/login')->assertOk();

        $this->post('/login', [
            'email' => 'ADMIN@example.com',
            'password' => 'correct-horse-battery-staple',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_invalid_credentials_do_not_authenticate_user(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'correct-horse-battery-staple',
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'incorrect-password',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_account_can_be_created_from_the_console_with_a_hashed_password(): void
    {
        $this->artisan('app:create-user')
            ->expectsQuestion('Nombre', 'Administradora')
            ->expectsQuestion('Correo electrónico', 'admin@example.com')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'parquimetro-seguro-2026')
            ->expectsQuestion('Confirma la contraseña', 'parquimetro-seguro-2026')
            ->expectsOutput('La cuenta se creó correctamente.')
            ->assertExitCode(0);

        $user = User::where('email', 'admin@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('parquimetro-seguro-2026', $user->password));
    }
}
