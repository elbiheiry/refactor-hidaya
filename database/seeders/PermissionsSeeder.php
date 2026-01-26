<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Define all modules and their permissions
        $modules = [
            // Admin Management
            'admin' => ['view', 'create', 'edit', 'delete'],
            'role' => ['view', 'create', 'edit', 'delete'],
            'permission' => ['view', 'create', 'edit', 'delete'],

            // Dashboard
            'dashboard' => ['view'],

            // Users
            'user' => ['view', 'create', 'edit', 'delete', 'block', 'unblock'],

            // Athkar
            'athkar-category' => ['view', 'create', 'edit', 'delete'],
            'athkar-subcategory' => ['view', 'create', 'edit', 'delete'],

            // Dua
            'dua-category' => ['view', 'create', 'edit', 'delete'],
            'dua-subcategory' => ['view', 'create', 'edit', 'delete'],

            // Music
            'song' => ['view', 'create', 'edit', 'delete'],
            'music' => ['view', 'create', 'edit', 'delete'],
            'music-album' => ['view', 'create', 'edit', 'delete'],

            // Quiz
            'quiz' => ['view', 'create', 'edit', 'delete'],
            'question' => ['view', 'create', 'edit', 'delete'],

            // Quran
            'chapter' => ['view', 'create', 'edit', 'delete'],
            'verse' => ['view', 'create', 'edit', 'delete'],

            // Radio
            'radio-station' => ['view', 'create', 'edit', 'delete'],
            'radio-playlist' => ['view', 'create', 'edit', 'delete'],

            // Reciter
            'reciter' => ['view', 'create', 'edit', 'delete'],
            'reciter-chapter' => ['view', 'create', 'edit', 'delete'],
            'reciter-verse' => ['view', 'create', 'edit', 'delete'],

            // Video
            'video' => ['view', 'create', 'edit', 'delete'],
            'video-album' => ['view', 'create', 'edit', 'delete'],

            // Banners
            'banner' => ['view', 'create', 'edit', 'delete'],
            'album-banner' => ['view', 'create', 'edit', 'delete'],

            // Reel
            'reel' => ['view', 'create', 'edit', 'delete'],

            // Subscription
            'subscription-plan' => ['view', 'create', 'edit', 'delete'],

            // Location
            'region' => ['view', 'create', 'edit', 'delete'],

            // FAQ
            'faq' => ['view', 'create', 'edit', 'delete'],

            // CMS
            'cms' => ['view', 'create', 'edit', 'delete'],

            // Notification
            'notification' => ['view', 'create', 'edit', 'delete', 'send'],

            // Mobile Screen
            'mobile-screen' => ['view', 'edit'],

            // Settings
            'setting' => ['view', 'edit'],

            // Radio Channels & Timeslots
            'channel' => ['view', 'create', 'edit', 'delete'],
            'timeslot' => ['view', 'create', 'edit', 'delete'],
        ];

        // Create all permissions
        $allPermissions = [];
        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                $permissionName = $action . '-' . $module;
                $permission = Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'admin'
                ]);
                $allPermissions[] = $permission;
                $this->command->info("Created permission: {$permissionName}");
            }
        }

        // Find or create Super Admin role
        $superAdminRole = Role::firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'admin'
        ]);

        // Assign all permissions to Super Admin role
        $superAdminRole->syncPermissions($allPermissions);

        $this->command->info("All permissions assigned to Super Admin role!");
        $this->command->info("Total permissions created: " . count($allPermissions));
    }
}
