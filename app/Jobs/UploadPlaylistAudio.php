<?php

namespace App\Jobs;

use App\Lib\AzuraRadio;
use App\Models\Playlist;
use App\Models\TimeSlot;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;

class UploadPlaylistAudio implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Playlist $playlist)
    {
        //
    }

    public function handle(): void
    {
        $station_id = $this->playlist->station_id;
        $playlistModel = $this->playlist;

        if ($playlistModel->playlist_id == "") {
            $playlist = AzuraRadio::createPlaylist($station_id, ['title' => $station_id . "-" . time()]);

            if (!empty($playlist) && isset($playlist->id)) {
                $playlistModel->playlist_id = $playlist->id;
                $playlistModel->save();
            }
        }

        if ($playlistModel->playlist_id != "") {
            $songs = $playlistModel->audio->map(fn($audio) => $audio->audio->audioFile());

            $batch = [];

            foreach ($songs as $song) {
                $batch[] = new UploadPlaylistAudioFile($playlistModel, $song);
            }

            $batch = Bus::batch($batch)
                ->then(function (Batch $batch) use ($station_id, $playlistModel) {
                    $playlistModel->song_uploaded = true;
                    $playlistModel->save();

                    $timeslot = TimeSlot::find($playlistModel->time_slot_id);
                    AzuraRadio::scheduleDay($station_id, $playlistModel->playlist_id, $playlistModel->day, $timeslot->start_time, $timeslot->end_time);
                    AzuraRadio::startStation($station_id);
                })
                ->dispatch();
        }
    }
}
