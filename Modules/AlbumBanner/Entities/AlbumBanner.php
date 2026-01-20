<?php

namespace Modules\AlbumBanner\Entities;

use Modules\Music\Entities\MusicAlbum;
use Illuminate\Database\Eloquent\Model;

class AlbumBanner extends Model
{
    //
    protected $guarded = [];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::select('album_banners.*', 'music_album.en_title', 'music_album.ar_title')->where('album_banners.id', '>', 0);
        $q = $q->leftjoin('music_album', function ($join) {
            $join->on('album_banners.music_album_id', '=', 'music_album.id');
        });
        $orderby = $orderby ? $orderby : 'created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {

            $q->where(function ($query) use ($search) {
                $query->where('music_album.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('music_album.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
    public function getImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }
    public function music_album()
    {
        return $this->belongsTo(MusicAlbum::class);
    }
}
