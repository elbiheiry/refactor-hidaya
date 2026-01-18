<?php

namespace Modules\Music\Entities;

use Illuminate\Database\Eloquent\Model;

class SongFavourite extends Model
{
    protected $primaryKey = 'id';
    public $table = "song_favourites";

    public function song()
    {
        return $this->belongsTo(Song::class);
    }
}
