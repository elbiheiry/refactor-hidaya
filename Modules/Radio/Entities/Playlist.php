<?php

namespace Modules\Radio\Entities;

use App\Enums\PlaylistModule;
use Modules\Dua\Entities\DuaSubcategory;
use App\Models\Reciter;
use App\Models\ReciterChapter;
use App\Models\ReciterVerse;
use App\Models\Song;
use Collective\Html\Eloquent\FormAccessible;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Modules\Athkar\Entities\AthkarSubcategory;

class Playlist extends Model
{
    use FormAccessible;

    protected $primaryKey = 'id';
    public $table = "playlists";
    //public $timestamps = false;
    protected $fillable = [
        'en_title',
        'ar_title',
        'fr_title',
        'hi_title',
        'ur_title',
        'ms_title',
        'id_title',
        'tr_title',
        'reciter_id',
        'modules',
        'time_slot_id',
        'day',
        'reciters',
        'module',
        'song_id',
        'playlist_id',
        'song_uploaded',
        'station_id',
    ];

    public $casts = [
        'modules' => 'array',
        'reciters' => 'array'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null, $station_id = null)
    {
        $q = Playlist::where('id', '>', 0)->where('station_id', $station_id);

        $orderby = $orderby ? $orderby : 'playlists.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('playlists.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('playlists.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function reciter(): BelongsTo
    {
        return $this->belongsTo(Reciter::class);
    }

    public function reciterChapters(): MorphToMany
    {
        return $this->morphedByMany(ReciterChapter::class, 'audio', 'playlist_audio')
            ->withTimestamps();
    }

    public function reciterVerses(): MorphToMany
    {
        return $this->morphedByMany(ReciterVerse::class, 'audio', 'playlist_audio')
            ->withTimestamps();
    }

    public function songs(): MorphToMany
    {
        return $this->morphedByMany(Song::class, 'audio', 'playlist_audio')
            ->withTimestamps();
    }

    public function duaSubcategories(): MorphToMany
    {
        return $this->morphedByMany(DuaSubcategory::class, 'audio', 'playlist_audio')
            ->withTimestamps();
    }

    public function athkarSubcategories(): MorphToMany
    {
        return $this->morphedByMany(AthkarSubcategory::class, 'audio', 'playlist_audio')
            ->withTimestamps();
    }

    public function audio(): HasMany
    {
        return $this->hasMany(PlaylistAudio::class);
    }

    public function getPlaylistAudioAttribute()
    {
        $data = [];

        foreach ($this->audio as $audio) {
            if ($audio->audio) {
                $data[PlaylistModule::fromClass(get_class($audio->audio))][] = $audio->audio->id;
            }
        }

        return $data;
    }
}
