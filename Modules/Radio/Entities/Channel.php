<?php

namespace Modules\Radio\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

class Channel extends Model
{
    use HasFactory;

    protected $fillable = [
        'ar_name',
        'en_name',
        'fr_name',
        'ur_name',
        'hi_name',
        'id_name',
        'ms_name',
        'tr_name',
        'image',
        'stream_url',
        'playlist_id'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'channels.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('channels.' . App::getLocale() . '_name', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function getImageAttribute($value)
    {
        return file_checker($value, 'image');
    }

    public function playlists()
    {
        return $this->hasMany(Playlist::class, 'station_id');
    }
}
