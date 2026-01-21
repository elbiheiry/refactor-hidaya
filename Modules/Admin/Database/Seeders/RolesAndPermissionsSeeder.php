<?php

namespace Modules\Admin\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // User Management
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',

            // Role Management
            'view-roles',
            'create-roles',
            'edit-roles',
            'delete-roles',

            // Permission Management
            'view-permissions',
            'create-permissions',
            'edit-permissions',
            'delete-permissions',

            // Content Management
            'view-content',
            'create-content',
            'edit-content',
            'delete-content',
            'publish-content',

            // Settings
            'view-settings',
            'edit-settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'admin']);
        }

        // Create roles and assign permissions

        // Super Admin - has all permissions
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'admin']);
        $superAdmin->givePermissionTo(Permission::all());

        // Admin - has most permissions
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'admin']);
        $admin->givePermissionTo([
            'view-users',
            'create-users',
            'edit-users',
            'view-roles',
            'view-permissions',
            'view-content',
            'create-content',
            'edit-content',
            'delete-content',
            'publish-content',
            'view-settings',
        ]);

        // Editor - content management
        $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'admin']);
        $editor->givePermissionTo([
            'view-content',
            'create-content',
            'edit-content',
            'publish-content',
        ]);

        // Moderator - can view and moderate content
        $moderator = Role::firstOrCreate(['name' => 'moderator', 'guard_name' => 'admin']);
        $moderator->givePermissionTo([
            'view-users',
            'view-content',
            'edit-content',
        ]);

        $this->command->info('Roles and permissions seeded successfully for admin guard!');
    }
}
