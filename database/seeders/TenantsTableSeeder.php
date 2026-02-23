<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

class TenantsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $tenants = [
            [
                'name' => 'Support',
                'short_code' => 'support',
                'url' => 'support.hidaya.local',
                'logo' => null,
            ],
            [
                'name' => 'Saudi Arabia',
                'short_code' => 'ksa',
                'url' => 'ksa.hidaya.me',
                'logo' => null,
            ],
            [
                'name' => 'Libya',
                'short_code' => 'libya',
                'url' => 'libya.hidaya.me',
                'logo' => null,
            ],
        ];

        foreach ($tenants as $tenant) {
            Tenant::create($tenant);
        }
    }
}
