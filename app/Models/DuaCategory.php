<?php

namespace App\Models;

use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

class DuaCategory extends Model
{
    protected $primaryKey = 'id';
    public $table = "dua_categories";
    protected $fillable = [
        'en_title',
        'ar_title',
        'image',
        'status',
        'for_kids',
        'search_title',
        'fr_title',
        'ur_title',
        'hi_title',
        'id_title',
        'ms_title',
        'tr_title'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = DuaCategory::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'dua_categories.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('dua_categories.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('dua_categories.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->search_title = normalizedArabic($model->ar_title);
        });
    }

    public function getImageAttribute($value)
    {
        return file_checker($value, '');
    }

    public function favorite()
    {
        return $this->hasMany("\App\Models\DuaSubcategoryFavourite", 'dua_category_id', 'id')->where('user_id', Auth::user()->id);
    }

    public function subcategory()
    {
        return $this->hasMany("\App\Models\DuaSubcategory", 'dua_category_id', 'id');
    }
}
