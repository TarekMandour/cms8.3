<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ActsAsAdmin;
use Tests\TestCase;

class AdminsAndRolesTest extends TestCase
{
    use ActsAsAdmin, RefreshDatabase;

    public function test_super_admin_can_create_an_admin_with_a_role(): void
    {
        $super = $this->createAdmin();
        $role = Role::where('name', 'admin')->first();

        $this->actingAs($super, 'admin')->post('/en/admin/admins/store', [
            'name' => 'New Admin',
            'job_title' => 'Manager',
            'email' => 'new@example.com',
            'phone' => '01000000001',
            'password' => 'secret-pass',
            'is_active' => 'active',
            'role_id' => $role->id,
        ])->assertRedirect();

        $created = Admin::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue($created->hasRole('admin'));
    }

    public function test_non_super_admin_cannot_grant_the_super_admin_role(): void
    {
        $manager = $this->createAdmin(['admins view', 'admins create']);
        $superRole = Role::where('name', Admin::SUPER_ADMIN_ROLE)->first();

        $this->actingAs($manager, 'admin')->post('/en/admin/admins/store', [
            'name' => 'Sneaky',
            'job_title' => 'Manager',
            'email' => 'sneaky@example.com',
            'phone' => '01000000002',
            'password' => 'secret-pass',
            'role_id' => $superRole->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('admins', ['email' => 'sneaky@example.com']);
    }

    public function test_non_super_admin_cannot_edit_a_super_admin(): void
    {
        $manager = $this->createAdmin(['admins view', 'admins edit']);
        $super = Admin::factory()->create();
        $super->assignRole(Admin::SUPER_ADMIN_ROLE);

        $this->actingAs($manager, 'admin')->get('/en/admin/admins/edit/'.$super->id)->assertForbidden();
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $super = $this->createAdmin();
        $other = Admin::factory()->create();

        $this->actingAs($super, 'admin')
            ->post('/en/admin/admins/delete', ['id' => [$super->id, $other->id]], $this->ajaxHeaders())
            ->assertOk();

        $this->assertNotSoftDeleted('admins', ['id' => $super->id]);
        $this->assertSoftDeleted('admins', ['id' => $other->id]);
    }

    public function test_role_can_be_created_with_permissions_for_the_admin_guard(): void
    {
        $super = $this->createAdmin();
        $permissions = Permission::whereIn('name', ['users view', 'users edit'])->pluck('id')->all();

        $this->actingAs($super, 'admin')->post('/en/admin/roles/store', [
            'name' => 'Support',
            'permissions' => $permissions,
        ])->assertRedirect();

        $role = Role::where('name', 'Support')->firstOrFail();
        $this->assertSame('admin', $role->guard_name);
        $this->assertEqualsCanonicalizing(['users view', 'users edit'], $role->permissions->pluck('name')->all());
    }

    public function test_role_name_must_be_unique(): void
    {
        $super = $this->createAdmin();

        $this->actingAs($super, 'admin')
            ->post('/en/admin/roles/store', ['name' => 'admin'], $this->ajaxHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_super_admin_role_cannot_be_edited_or_deleted(): void
    {
        $super = $this->createAdmin();
        $superRole = Role::where('name', Admin::SUPER_ADMIN_ROLE)->first();

        $this->actingAs($super, 'admin')->get('/en/admin/roles/edit/'.$superRole->id)->assertForbidden();

        $this->actingAs($super, 'admin')
            ->post('/en/admin/roles/delete', ['id' => [$superRole->id]], $this->ajaxHeaders())
            ->assertOk();

        $this->assertDatabaseHas('roles', ['id' => $superRole->id]);
    }

    public function test_super_admin_passes_permissions_added_later(): void
    {
        $super = $this->createAdmin();
        Permission::create(['name' => 'reports view', 'guard_name' => 'admin']);

        $this->assertTrue($super->can('reports view'));
    }
}
