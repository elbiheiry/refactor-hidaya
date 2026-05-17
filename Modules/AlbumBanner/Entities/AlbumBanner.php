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
        $q = self::select('album_banners.*', 'mat.title as album_title')->where('album_banners.id', '>', 0);
        $tenantId = app('tenant')->id ?? null;
        if ($tenantId) {
            $q->where('album_banners.tenant_id', $tenantId);
        }
        $q = $q->leftJoin('music_album', function ($join) {
            $join->on('album_banners.music_album_id', '=', 'music_album.id');
        })->leftJoin('music_album_translations as mat', function ($join) {
            $join->on('mat.music_album_id', '=', 'music_album.id')
                ->where('mat.locale', '=', 'en');
        });
        $orderby = $orderby ? $orderby : 'album_banners.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('mat.title', 'LIKE', '%' . $search . '%');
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
