<?php

namespace Modules\Admin\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Admin\Entities\Admin;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Create Super Admin
        $superAdmin = Admin::firstOrCreate(
            ['email' => 'superadmin@hidaya.com'],
            [
                'name' => 'Super Administrator',
                'username' => 'superadmin',
                'password' => Hash::make('password'),
                'is_active' => true,
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        // Assign super-admin role
        $superAdminRole = Role::where('name', 'super-admin')->where('guard_name', 'admin')->first();
        if ($superAdminRole) {
            $superAdmin->assignRole($superAdminRole);
        }

        // Create Regular Admin
        $admin = Admin::firstOrCreate(
            ['email' => 'admin@hidaya.com'],
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'is_active' => true,
                'is_super_admin' => false,
                'email_verified_at' => now(),
            ]
        );

        // Assign admin role
        $adminRole = Role::where('name', 'admin')->where('guard_name', 'admin')->first();
        if ($adminRole) {
            $admin->assignRole($adminRole);
        }

        // Create Editor Admin
        $editor = Admin::firstOrCreate(
            ['email' => 'editor@hidaya.com'],
            [
                'name' => 'Editor',
                'username' => 'editor',
                'password' => Hash::make('password'),
                'is_active' => true,
                'is_super_admin' => false,
                'email_verified_at' => now(),
            ]
        );

        // Assign editor role
        $editorRole = Role::where('name', 'editor')->where('guard_name', 'admin')->first();
        if ($editorRole) {
            $editor->assignRole($editorRole);
        }

        $this->command->info('Admin users seeded successfully!');
        $this->command->info('Super Admin - Email: superadmin@hidaya.com, Password: password');
        $this->command->info('Admin - Email: admin@hidaya.com, Password: password');
        $this->command->info('Editor - Email: editor@hidaya.com, Password: password');
    }
}
