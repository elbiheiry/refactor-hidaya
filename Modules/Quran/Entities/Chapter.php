<?php

namespace Modules\Quran\Entities;

use Illuminate\Database\Eloquent\Model;

class Chapter extends Model
{
    protected $fillable = [
        'ar_title',
        'en_title',
        'fr_title',
        'ur_title',
        'hi_title',
        'id_title',
        'ms_title',
        'tr_title',
        'image',
        'for_kids',
        'status',
        'search_title'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = Chapter::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'chapters.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('chapters.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('chapters.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function getImageAttribute($value)
    {
        return file_checker($value, '');
    }

    public function getFileAttribute($value)
    {
        return file_checker($value, '');
    }

    public function verses()
    {
        return $this->hasMany(Verse::class, 'chapter_id');
    }
}
