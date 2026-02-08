<?php

namespace Database\Seeders;

use Modules\Radio\Entities\Channel;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ChannelsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        for ($i = 0; $i < 3; $i++) {
            Channel::create([
                'ar_name' => 'قناة ' . ($i + 1),
                'en_name' => 'Channel ' . ($i + 1),
                'fr_name' => 'Chaîne ' . ($i + 1),
                'ur_name' => 'چینل ' . ($i + 1),
                'hi_name' => 'चैनल ' . ($i + 1),
                'id_name' => 'Saluran ' . ($i + 1),
                'ms_name' => 'Saluran ' . ($i + 1),
                'tr_name' => 'Kanal ' . ($i + 1),
                'image' => 'channel' . ($i + 1) . '.png',
                'stream_url' => 'http://streamurl' . ($i + 1) . '.com/stream',
            ]);
        }
    }
}
