<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_layout_offers_the_light_dark_toggle_and_applies_it_before_painting(): void
    {
        $this->get('/ingresar')->assertOk()->assertSee('data-theme-toggle', false)->assertSee("localStorage.getItem('tema')", false);

        $student = User::factory()->create();
        $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('data-theme-toggle', false);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Modo oscuro');
    }

    public function test_heartbeat_touches_the_database_and_answers_ok(): void
    {
        $this->get('/latido')->assertOk()->assertSee('ok')->assertHeader('Cache-Control', 'no-store, private');
    }
}
