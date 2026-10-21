<?php

namespace Modules\Quran\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class Verse extends Model implements TranslatableContract
{
    use Translatable;

    protected static function booted(): void
    {
        static::saved(function () {
            Cache::increment('quran_search_cache_version_v2');
        });
    }

    public $translatedAttributes = ['title'];

    protected $casts = [
        'verse_number' => 'integer'
    ];

    protected $hidden = [
        'search_title'
    ];

    protected $fillable = [
        'search_title',
        'keyword',
        'description',
        'chapter_id',
        'verse_number',
        'status'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null, $input = null)
    {
        $q = self::where('id', '>', 0);
        if (isset($input['chapter_id']) && $input['chapter_id'] != "") {
            $q->where('chapter_id', $input['chapter_id']);
        }

        $orderby = $orderby ? $orderby : 'verses.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->whereHas('translations', function ($query) use ($search) {
                $query->where('title', 'LIKE', '%' . $search . '%');
            })->orWhere(function ($query) use ($search) {
                $query->where('verses.description', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function getFileAttribute($value)
    {
        return file_checker($value, 'audio');
    }

    public function getEnLyricsAttribute($value)
    {
        return file_checker($value, 'text.lrc');
    }

    public function getArLyricsAttribute($value)
    {
        return file_checker($value, 'text.lrc');
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function reciter()
    {
        return $this->belongsTo(\Modules\Reciter\Entities\Reciter::class, 'reciter_id');
    }

    public function reciter_verse()
    {
        return $this->hasMany(\Modules\Reciter\Entities\ReciterVerse::class, 'verse_id');
    }
}
