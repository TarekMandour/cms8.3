<?php

namespace Tests\Concerns;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Spatie\Permission\Models\Role;

trait ActsAsAdmin
{
    protected function seedPermissions(): void
    {
        $this->seed(PermissionSeeder::class);
    }

    /**
     * Create an admin holding the given role ("super admin" or "admin"), or a
     * custom role holding only the given permissions.
     *
     * @param  array<int, string>|string  $roleOrPermissions
     */
    protected function createAdmin(array|string $roleOrPermissions = Admin::SUPER_ADMIN_ROLE): Admin
    {
        $this->seedPermissions();

        $admin = Admin::factory()->create();

        if (is_string($roleOrPermissions)) {
            $admin->assignRole($roleOrPermissions);

            return $admin;
        }

        $role = Role::create(['name' => 'custom '.uniqid(), 'guard_name' => 'admin']);
        $role->givePermissionTo($roleOrPermissions);
        $admin->assignRole($role);

        return $admin;
    }

    protected function ajaxHeaders(): array
    {
        return ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
    }
}
