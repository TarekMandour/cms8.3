<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_admin_can_login(): void
    {
        $admin = Admin::factory()->create();

        $this->post('/en/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $admin = Admin::factory()->create();

        $this->post('/en/admin/login', ['email' => $admin->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $admin = Admin::factory()->inactive()->create();

        $this->post('/en/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_login_is_throttled_after_too_many_attempts(): void
    {
        $admin = Admin::factory()->create();
        RateLimiter::clear(strtolower($admin->email).'|127.0.0.1');

        foreach (range(1, 5) as $ignored) {
            $this->post('/en/admin/login', ['email' => $admin->email, 'password' => 'wrong']);
        }

        // Even the correct password is refused while throttled.
        $this->post('/en/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_logout_requires_post_and_ends_the_session(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')->get('/en/admin/logout')->assertStatus(405);

        $this->actingAs($admin, 'admin')->post('/en/admin/logout')->assertRedirect();

        $this->assertGuest('admin');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/en/admin/dashboard')->assertRedirect();
    }
}
