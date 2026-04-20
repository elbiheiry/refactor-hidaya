<?php

namespace Modules\Music\Entities;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class MusicAlbum extends Model implements TranslatableContract
{
    use Translatable, BelongsToTenant;

    protected $hidden = ['translations'];

    public $table = "music_album";
    public $translatedAttributes = ['title'];
    protected $guarded = [];
    protected $fillable = [
        'tenant_id',
        'image',
        'status',
        'for_kids',
        'search_title'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'music_album.created_at';
        $order = $order ? $order : 'desc';

        if (in_array($orderby, ['title', 'en_title', 'ar_title'])) {
            $orderby = 'music_album.created_at';
        }

        if ($search && !empty($search)) {
            $q->whereTranslationLike('title', '%' . $search . '%');
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public static function boot()
    {
        parent::boot();
        static::saved(function ($model) {
            if ($model->translations()->where('locale', 'ar')->exists()) {
                $arTitle = $model->translate('ar')->title ?? '';
                if ($model->search_title !== normalizedArabic($arTitle)) {
                    $model->search_title = normalizedArabic($arTitle);
                    $model->saveQuietly();
                }
            }
        });
    }


    public function getImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function favorite()
    {
        return $this->hasMany(SongFavourite::class, 'music_album_id', 'id')->where('user_id', Auth::user()->id);
    }

    public function songs()
    {
        return $this->hasMany(Song::class);
    }
}
