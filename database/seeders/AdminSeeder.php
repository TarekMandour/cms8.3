<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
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
        ]);

        $role = Role::find(1);
        $result->syncRoles([]);
        $result->assignRole($role->name);

    }
}
