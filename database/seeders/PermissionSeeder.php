<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $allPermissions = [
            // Dashboard
            'dashboard view',

            // Settings
            'settings edit',

            // Users
            'users view', 'users create', 'users edit', 'users delete',

            // Admins
            'admins view', 'admins create', 'admins edit', 'admins delete',

            // Notifications
            'notifications view', 'notifications create', 'notifications delete',

            // Pages
            'pages view', 'pages create', 'pages edit', 'pages delete',

            // Categories
            'categories view', 'categories create', 'categories edit', 'categories delete',

            // Roles
            'roles view', 'roles create', 'roles edit', 'roles delete',

            // <modules:permissions>
        ];

        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'admin']);
        }

        // ── Super Admin ──────────────────────────────────────────────────────
        $superAdmin = Role::firstOrCreate(['name' => 'super admin', 'guard_name' => 'admin']);
        $superAdmin->syncPermissions($allPermissions);

        // ── Admin ─────────────────────────────────────────────────────────────
        // All permissions except role/admin management
        $adminPermissions = array_diff($allPermissions, [
            'roles create', 'roles edit', 'roles delete',
            'admins create', 'admins edit', 'admins delete',
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'admin']);
        $adminRole->syncPermissions(array_values($adminPermissions));
    }
}
