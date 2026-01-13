<?php

namespace App\Jobs;

use App\Lib\AzuraRadio;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Entities\Playlist;

class UploadPlaylistAudioFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public function __construct(
        public Playlist $playlist,
        public $file
    ) {
        //
    }

    public function handle(): void
    {
        $station_id = config('app.admin_station_id');

        $radio_song = AzuraRadio::saveSong($station_id, [
            'file' => base64_encode(file_get_contents($this->file)),
            'path' => time() . '.mp3',
        ]);

        if (isset($radio_song->id)) {
            AzuraRadio::attachSong($station_id, $radio_song->id, ['playlist' => [$this->playlist->playlist_id]]);
        }
    }
}
