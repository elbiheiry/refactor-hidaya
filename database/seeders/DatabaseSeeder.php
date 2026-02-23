<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->call(TenantsTableSeeder::class);
        $this->call(ChannelsSeeder::class);
        $this->call(PermissionsSeeder::class);
        // $this->call(UsersTableSeeder::class);
    }
}
