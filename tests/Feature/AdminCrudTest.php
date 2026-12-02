<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ActsAsAdmin;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use ActsAsAdmin, RefreshDatabase;

    public function test_user_can_be_edited_and_keeps_the_password_when_it_is_left_blank(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['password' => 'original-pass']);
        $hash = $user->password;

        $this->actingAs($admin, 'admin')->get('/en/admin/users/edit/'.$user->id)->assertOk();
        $this->actingAs($admin, 'admin')->post('/en/admin/users/update', [
            'id' => $user->id, 'name' => 'Renamed', 'email' => $user->email, 'phone' => $user->phone, 'password' => '',
        ])->assertRedirect();

        $this->assertSame('Renamed', $user->fresh()->name);
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_user_phone_and_email_must_be_unique(): void
    {
        $admin = $this->createAdmin();
        User::factory()->create(['email' => 'taken@example.com', 'phone' => '0100000001']);

        $this->actingAs($admin, 'admin')->post('/en/admin/users/store', [
            'name' => 'Dup', 'email' => 'TAKEN@example.com', 'phone' => '0100 000 001', 'password' => 'secret-pass',
        ], $this->ajaxHeaders())->assertStatus(422)->assertJsonValidationErrors(['email', 'phone']);
    }

    public function test_user_created_by_an_admin_can_sign_in_to_the_api_with_the_password(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/users/store', [
            'name' => 'Walk-in', 'phone' => '0100 000 777', 'password' => 'secret-pass',
        ])->assertRedirect();

        $this->postJson('/api/v1/auth/login', ['login' => '0100000777', 'password' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('data.user.verified', true);
    }

    public function test_users_can_be_listed_searched_exported_and_deleted(): void
    {
        $admin = $this->createAdmin();
        User::factory()->create(['name' => 'Findable Person']);
        $other = User::factory()->create(['name' => 'Someone Else']);

        $this->actingAs($admin, 'admin')
            ->get('/en/admin/users?search=Findable', $this->ajaxHeaders())
            ->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($admin, 'admin')->get('/en/admin/users/export')->assertOk()->assertDownload('users.xlsx');

        $this->actingAs($admin, 'admin')
            ->post('/en/admin/users/delete', ['id' => [$other->id]], $this->ajaxHeaders())
            ->assertJson(['message' => 'success']);
        $this->assertSoftDeleted('users', ['id' => $other->id]);
    }

    public function test_page_can_be_edited_and_deleted(): void
    {
        $admin = $this->createAdmin();
        $page = Page::create(['name' => 'About', 'slug' => 'about', 'type' => 'blank']);

        $this->actingAs($admin, 'admin')->get('/en/admin/pages/edit/'.$page->id)->assertOk();
        $this->actingAs($admin, 'admin')->post('/en/admin/pages/update', [
            'id' => $page->id, 'name' => 'About us', 'slug' => 'about', 'type' => 'section',
        ])->assertRedirect();

        $this->assertSame('About us', $page->fresh()->name);

        $this->actingAs($admin, 'admin')
            ->post('/en/admin/pages/delete', ['id' => [$page->id]], $this->ajaxHeaders())
            ->assertJson(['message' => 'success']);
        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
    }

    public function test_admin_can_be_updated_and_its_role_changed(): void
    {
        $super = $this->createAdmin();
        $target = Admin::factory()->create();
        $target->assignRole('admin');
        $newRole = Role::create(['name' => 'Support', 'guard_name' => 'admin']);

        $this->actingAs($super, 'admin')->post('/en/admin/admins/update', [
            'id' => $target->id, 'name' => 'Updated', 'job_title' => 'Lead',
            'email' => $target->email, 'phone' => $target->phone, 'role' => $newRole->id,
        ])->assertRedirect();

        $this->assertSame('Updated', $target->fresh()->name);
        $this->assertTrue($target->fresh()->hasRole('Support'));
        $this->assertFalse($target->fresh()->hasRole('admin'));
    }

    public function test_admin_edit_form_preselects_the_spatie_role(): void
    {
        $super = $this->createAdmin();
        $target = Admin::factory()->create();
        $role = Role::create(['name' => 'Support', 'guard_name' => 'admin']);
        $target->assignRole($role);

        $this->actingAs($super, 'admin')->get('/en/admin/admins/edit/'.$target->id)
            ->assertOk()
            ->assertSee('value="'.$role->id.'" selected', false);
    }

    public function test_role_permissions_can_be_changed(): void
    {
        $super = $this->createAdmin();
        $role = Role::create(['name' => 'Support', 'guard_name' => 'admin']);
        $role->givePermissionTo('users view');
        $new = Permission::whereIn('name', ['pages view'])->pluck('id')->all();

        $this->actingAs($super, 'admin')->get('/en/admin/roles/edit/'.$role->id)->assertOk();
        $this->actingAs($super, 'admin')->post('/en/admin/roles/update', [
            'id' => $role->id, 'name' => 'Support', 'permissions' => $new,
        ])->assertRedirect();

        $this->assertSame(['pages view'], $role->fresh()->permissions->pluck('name')->all());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function protectedActions(): array
    {
        return [
            'users create form' => ['get', '/en/admin/users/create', 'users create'],
            'users edit form' => ['get', '/en/admin/users/edit/1', 'users edit'],
            'admins create form' => ['get', '/en/admin/admins/create', 'admins create'],
            'roles create form' => ['get', '/en/admin/roles/create', 'roles create'],
            'pages create form' => ['get', '/en/admin/pages/create', 'pages create'],
            'broadcast create form' => ['get', '/en/admin/notifications/create', 'notifications create'],
            'settings form' => ['get', '/en/admin/settings/edit', 'settings edit'],
            'categories delete' => ['post', '/en/admin/categories/delete', 'categories delete'],
            'broadcast delete' => ['post', '/en/admin/notifications/delete', 'notifications delete'],
        ];
    }

    #[DataProvider('protectedActions')]
    public function test_action_requires_its_permission(string $method, string $url, string $permission): void
    {
        $everythingElse = Permission::where('name', '!=', $permission)->pluck('name')->all();
        $admin = $this->createAdmin($everythingElse);

        $this->actingAs($admin, 'admin')->{$method}($url, $method === 'post' ? ['id' => [1]] : [])->assertForbidden();
    }

    public function test_deactivated_admin_is_signed_out_on_the_next_request(): void
    {
        $admin = $this->createAdmin();
        $admin->update(['is_active' => 'inactive']);

        $this->actingAs($admin, 'admin')->get('/en/admin/dashboard')->assertRedirect('/en/admin/login');
        $this->assertGuest('admin');
    }
}
