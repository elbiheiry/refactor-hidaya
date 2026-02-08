<?php

namespace Database\Seeders;

use Illuminate\Support\Str;
use Modules\Common\Entities\MobileScreen;
use Illuminate\Database\Seeder;

class MobileScreenSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $screens = [
            "Radio",
            "Live Streaming",
            "Quran Reading And Streaming",
            "Read Quran",
            "Interactive Quran",
            "Ehfaz",
            "Kids Section",
            "Games",
            "Shazam Hidaya",
            "Your Favorite Reciters",
            "Reels",
            "Azkar",
            "Anasheed",
            "Qibla ",
            "Prayer Time",
            "Calender",
            "Subscribe To have ",
            "Profile",
            "My Reels",
            "Near Mosques",
            "Languages",
            "My Transaction",
            "Favorite",
        ];

        collect($screens)->each(function ($screen) {
            MobileScreen::create([
                'title' => $screen,
                'destination' => Str::camel($screen),
            ]);
        });
    }
}
