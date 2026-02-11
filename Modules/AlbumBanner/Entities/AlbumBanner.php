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
        $q = self::with(['music_album.translations'])->where('album_banners.id', '>', 0);
        $orderby = $orderby ? $orderby : 'created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->whereHas('music_album', function ($query) use ($search) {
                $query->whereTranslationLike('title', '%' . $search . '%');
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
