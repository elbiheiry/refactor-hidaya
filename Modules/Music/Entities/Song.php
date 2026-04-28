<?php

namespace Modules\Music\Entities;

use App\Traits\BelongsToTenant;
use App\Interfaces\HasAudio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Modules\Reciter\Entities\Reciter;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class Song extends Model implements HasAudio, TranslatableContract
{
    use Translatable, BelongsToTenant;

    public $translatedAttributes = ['title'];
    protected $guarded = [];
    protected $appends = ['is_favourite'];
    protected $fillable = [
        'tenant_id',
        'search_title',
        'music_album_id',
        'reciter_id',
        'image',
        'file',
        'type',
        'duration',
        'status'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby ??= 'songs.created_at';
        $order ??= 'desc';

        if ($orderby === 'title') {
            $orderby = 'songs.created_at';
        }

        if ($search && !empty($search)) {
            $q->whereTranslationLike('title', '%' . $search . '%');
        }

        return $q->orderBy($orderby, $order);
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

    public function getFileAttribute($value)
    {
        return file_checker($value, 'audio');
    }

    public function music_album(): BelongsTo
    {
        return $this->belongsTo(MusicAlbum::class);
    }

    public function singer(): BelongsTo
    {
        return $this->belongsTo(Reciter::class, 'reciter_id');
    }

    public function getIsFavouriteAttribute()
    {
        if (array_key_exists('is_favourite', $this->attributes)) {
            return (int) $this->attributes['is_favourite'];
        }

        $userId = Auth::id();
        if (!$userId) {
            return 0;
        }

        return SongFavourite::where(['user_id' => $userId, 'song_id' => $this->id])->exists() ? 1 : 0;
    }

    public function scopeForKids($query, $for_kids = true)
    {
        return $query->whereHas('music_album', fn($q) => $q->whereForKids($for_kids));
    }

    public function audioFile(): ?string
    {
        return $this->file;
    }
}
