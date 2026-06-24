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
                'id' => 1,
                'name' => 'South Africa',
                'country' => 'South Africa',
                'phone_code' => '+27',
                'short_code' => 'za',
                'url' => 'za.hidaya.me',
                'logo' => null,
                'flag' => 'south-africa-flag-icon.png',
                'free_trial' => false,
                'redirection' => 'register',
                'status' => 1,
            ],
            [
                'id' => 2,
                'name' => 'Syria',
                'country' => 'Syria',
                'phone_code' => '+963',
                'short_code' => 'sy',
                'url' => 'sy.hidaya.me',
                'logo' => null,
                'flag' => 'Flag-Syria.png',
                'free_trial' => false,
                'redirection' => 'register',
                'status' => 1,
            ],
            [
                'id' => 3,
                'name' => 'Libya',
                'country' => 'Libya',
                'phone_code' => '+218',
                'short_code' => 'libya',
                'url' => 'libya.hidaya.me',
                'logo' => null,
                'flag' => null,
                'free_trial' => false,
                'redirection' => 'register',
                'status' => 1,
            ],
        ];

        foreach ($tenants as $tenant) {
            $tenantId = (int) $tenant['id'];
            unset($tenant['id']);

            Tenant::updateOrCreate(
                ['id' => $tenantId],
                $tenant
            );
        }
    }
}
