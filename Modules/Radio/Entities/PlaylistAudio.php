<?php

namespace Modules\Radio\Entities;

use Modules\Radio\Entities\Playlist;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PlaylistAudio extends Model
{
    use HasFactory;

    protected $fillable = ['playlist_id'];

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    public function audio(): MorphTo
    {
        return $this->morphTo();
    }
}
