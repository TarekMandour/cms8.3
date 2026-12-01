<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $result = Admin::create([
            'name' => 'Admin',
            'job_title' => 'Administrator',
            'email' => 'admin@admin.com',
            'phone' => '0100100100',
            'password' => bcrypt('password'),
            'is_active' => 'active',
            'role_id' => 1,
        ]);

        $role = Role::find(1);
        $result->syncRoles([]);
        $result->assignRole($role->name);

    }
}
