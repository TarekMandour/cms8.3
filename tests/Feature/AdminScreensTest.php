<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsAdmin;
use Tests\TestCase;

class AdminScreensTest extends TestCase
{
    use ActsAsAdmin, RefreshDatabase;

    /**
     * @return array<string, array<int, string>>
     */
    public static function screens(): array
    {
        return [
            'dashboard' => ['/en/admin/dashboard'],
            'settings' => ['/en/admin/settings/edit'],
            'admins list' => ['/en/admin/admins'],
            'admins create' => ['/en/admin/admins/create'],
            'users list' => ['/en/admin/users'],
            'users create' => ['/en/admin/users/create'],
            'roles list' => ['/en/admin/roles'],
            'roles create' => ['/en/admin/roles/create'],
            'pages list' => ['/en/admin/pages'],
            'pages create' => ['/en/admin/pages/create'],
            'notifications list' => ['/en/admin/notifications'],
            'notifications create' => ['/en/admin/notifications/create'],
            'categories list' => ['/en/admin/categories'],
        ];
    }

    #[DataProvider('screens')]
    public function test_screen_renders_for_a_super_admin(string $url): void
    {
        $this->seed(SettingSeeder::class);
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->get($url)->assertOk();
    }

    public function test_users_can_be_created_with_only_an_email_or_only_a_phone(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/users/store', [
            'name' => 'By email', 'email' => 'a@example.com', 'password' => 'secret-pass',
        ])->assertRedirect();

        $this->actingAs($admin, 'admin')->post('/en/admin/users/store', [
            'name' => 'By phone', 'phone' => '01111111111', 'password' => 'secret-pass',
        ])->assertRedirect();

        $this->actingAs($admin, 'admin')->post('/en/admin/users/store', [
            'name' => 'Neither', 'password' => 'secret-pass',
        ])->assertSessionHasErrors(['phone', 'email']);

        $this->assertSame(2, User::count());
    }

    public function test_page_slug_must_be_unique_and_a_page_can_be_created(): void
    {
        $admin = $this->createAdmin();

        $payload = ['name' => 'About', 'slug' => 'about', 'type' => 'section', 'description' => '<p>Hi</p>'];

        $this->actingAs($admin, 'admin')->post('/en/admin/pages/store', $payload)->assertRedirect();
        $this->actingAs($admin, 'admin')->post('/en/admin/pages/store', $payload)->assertSessionHasErrors('slug');

        $this->assertSame(1, Page::count());
    }

    public function test_notification_can_be_created(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/notifications/store', [
            'title' => 'Hello', 'body' => 'World',
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', ['title' => 'Hello', 'admin_id' => $admin->id]);
    }
}
