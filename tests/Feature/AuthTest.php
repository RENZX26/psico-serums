<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('PSICO');
        $this->get('/ingresar')->assertOk();
        $this->get('/registro')->assertOk();
        $this->get('/recuperar-clave')->assertOk();
    }

    public function test_a_visitor_can_register_as_free_student_and_cannot_choose_role(): void
    {
        $this->post('/registro', [
            'name' => 'Ana Quispe',
            'email' => 'ana@example.com',
            'password' => 'clave1234',
            'password_confirmation' => 'clave1234',
            'terms' => '1',
            'role' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'ana@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(Role::Student, $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_requires_terms_and_valid_password(): void
    {
        $this->post('/registro', [
            'name' => 'Ana', 'email' => 'ana@example.com',
            'password' => 'corta', 'password_confirmation' => 'corta',
        ])->assertSessionHasErrors(['password', 'terms']);

        $this->assertGuest();
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'clave1234']);

        $this->post('/ingresar', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/ingresar', ['email' => $user->email, 'password' => 'clave1234'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/salir')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/ingresar', ['email' => $user->email, 'password' => 'mala']);
        }

        $this->post('/ingresar', ['email' => $user->email, 'password' => 'password1'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_suspended_accounts_cannot_log_in_and_lose_their_session(): void
    {
        $user = User::factory()->suspended()->create(['password' => 'clave1234']);

        $this->post('/ingresar', ['email' => $user->email, 'password' => 'clave1234'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/inicio')->assertRedirect(route('login'));
    }

    public function test_guests_are_redirected_and_students_cannot_open_the_admin_panel(): void
    {
        $this->get('/inicio')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));

        $student = User::factory()->create();
        $this->actingAs($student)->get('/admin')->assertForbidden();
        $this->actingAs($student)->get('/admin/preguntas')->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_password_reset_link_can_be_requested(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $user = User::factory()->create();

        $this->post('/recuperar-clave', ['email' => $user->email])->assertSessionHas('success');

        \Illuminate\Support\Facades\Notification::assertSentTo($user, \Illuminate\Auth\Notifications\ResetPassword::class);
    }
}
