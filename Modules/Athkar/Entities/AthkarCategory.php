<?php

namespace Modules\Athkar\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AthkarCategory extends Model
{

    protected $primaryKey = 'id';
    public $table = "athkar_categories";
    protected $fillable = [
        'ar_title',
        'en_title',
        'fr_title',
        'ur_title',
        'hi_title',
        'id_title',
        'ms_title',
        'tr_title',
        'search_title',
        'image',
        'status',
        'for_kids'

    ];
    //public $timestamps = false;

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'athkar_categories.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('athkar_categories.' . App::getLocale() . '_title', 'LIKE', '%' . $search . '%');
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
        return file_checker($value, 'avatar');
    }
    public function favorite()
    {
        return $this->hasMany("\Modules\Athkar\Entities\AthkarSubcategoryFavourite", 'athkar_category_id', 'id')->where('user_id', Auth::user()->id);
    }
    public function subcategory()
    {
        return $this->hasMany("\Modules\Athkar\Entities\AthkarSubcategory", 'athkar_category_id', 'id');
    }
}
