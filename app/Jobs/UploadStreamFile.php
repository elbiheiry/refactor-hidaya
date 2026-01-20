<?php

namespace App\Jobs;

use App\Lib\AzuraRadio;
use Modules\Athkar\Entities\AthkarSubcategory;
use Modules\Dua\Entities\DuaSubcategory;
use Modules\Reciter\Entities\{ReciterChapter, ReciterVerse};
use Modules\Music\Entities\Song;
use App\Models\Stream;
use Modules\User\Entities\User;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;

class UploadStreamFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    /**
     * Create a new job instance.
     */
    public function __construct(public $station_id, public $songIdArray, public Stream $stream)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        foreach ($this->songIdArray as $index => $object) {
            if ($index == 'quran_streaming_id' && ($object != "" && $object != null)) {
                // Handle QuranStreaming module
                $quranStreamingIdsArray = explode(',', $object);
                foreach ($quranStreamingIdsArray as $quranStreamingId) {
                    $reciterChapter = ReciterChapter::find($quranStreamingId);

                    if ($reciterChapter != null) {
                        $audio = file_get_contents($reciterChapter->audioFile());
                        $mp3_encoded = base64_encode($audio);

                        $param = ['file' => $mp3_encoded, 'path' => time() . '.mp3'];
                        $file = AzuraRadio::saveSong($this->station_id, $param);
                        if ($file != null) {
                            AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => [$this->stream->playlist_id]]);
                        }
                    }
                }
            }

            if ($index == 'quran_id' && ($object != "" && $object != null)) {
                // Handle Quran module
                $quranIdsArray = explode(',', $object);
                foreach ($quranIdsArray as $quranId) {
                    $reciterVerse = ReciterVerse::find($quranId);

                    if ($reciterVerse != null) {
                        $audio = file_get_contents($reciterVerse->audioFile());
                        $mp3_encoded = base64_encode($audio);

                        $param = ['file' => $mp3_encoded, 'path' => time() . '.mp3'];

                        $file = AzuraRadio::saveSong($this->station_id, $param);

                        if ($file != null) {
                            AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => [$this->stream->playlist_id]]);
                        }
                    }
                }
            }

            if ($index == 'dua_id' && ($object != "" && $object != null)) {
                // Handle Dua module
                $duaIdsArray = explode(',', $object);
                foreach ($duaIdsArray as $duaId) {
                    $duaSubcategory = DuaSubcategory::find($duaId);

                    if ($duaSubcategory != null) {
                        $audio = file_get_contents($duaSubcategory->audioFile());
                        $mp3_encoded = base64_encode($audio);

                        $param = ['file' => $mp3_encoded, 'path' => time() . '.mp3'];

                        $file = AzuraRadio::saveSong($this->station_id, $param);

                        if ($file != null) {
                            AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => [$this->stream->playlist_id]]);
                        }
                    }
                }
            }

            if ($index == 'athkar_id' && ($object != "" && $object != null)) {
                // Handle Athkar module
                $athkarIdsArray = explode(',', $object);
                foreach ($athkarIdsArray as $athkarId) {
                    $athkarSubcategory = AthkarSubcategory::find($athkarId);

                    if ($athkarSubcategory != null) {
                        $audio = file_get_contents($athkarSubcategory->audioFile());
                        $mp3_encoded = base64_encode($audio);

                        $param = ['file' => $mp3_encoded, 'path' => time() . '.mp3'];
                        $file = AzuraRadio::saveSong($this->station_id, $param);

                        if ($file != null) {
                            AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => [$this->stream->playlist_id]]);
                        }
                    }
                }
            }

            if ($index == 'anasheed_id' && ($object != "" && $object != null)) {
                // Handle Anasheed module
                $anasheedIdsArray = explode(',', $object);
                foreach ($anasheedIdsArray as $anasheedId) {

                    $anasheed = Song::find($anasheedId);

                    if ($anasheed != null) {
                        $audio = file_get_contents($anasheed->audioFile());
                        $mp3_encoded = base64_encode($audio);

                        $param = ['file' => $mp3_encoded, 'path' => time() . '.mp3'];

                        $file = AzuraRadio::saveSong($this->station_id, $param);

                        if ($file != null) {
                            AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => [$this->stream->playlist_id]]);
                        }
                    }
                }
            }
        }

        $this->stream->song_uploaded = true;
        $this->stream->save();
    }
}
