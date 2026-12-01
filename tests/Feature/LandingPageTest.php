<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_route_redirects_guests_to_login_page(): void
    {
        $this->get('/staf')
            ->assertRedirect(route('login'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_admin_is_redirected_to_admin_dashboard_without_animation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/staf')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_owner_is_redirected_to_owner_dashboard_without_animation(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/staf')
            ->assertRedirect(route('owner.dashboard'));
    }

    public function test_kasir_is_redirected_to_kasir_dashboard_without_animation(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->get('/staf')
            ->assertRedirect(route('kasir.dashboard'));
    }

    public function test_login_page_renders_form_with_splash_overlay(): void
    {
        $response = $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('name="login"', false)
            ->assertSee('name="password"', false)
            ->assertSee('splash-progress-bar');
    }

    public function test_root_returns_customer_landing_page_and_staf_redirects_to_login(): void
    {
        $this->get('/')->assertOk()->assertSee('ABS Cafe');
        $this->get(route('staf.landing'))->assertRedirect(route('login'));
    }

    public function test_logout_redirects_to_login_with_success_message(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/logout')
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Anda telah berhasil keluar.');
    }
}
