<?php

namespace Modules\Athkar\Entities;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class AthkarCategory extends Model implements TranslatableContract
{
    use Translatable, BelongsToTenant;

    protected $hidden = ['translations'];

    protected $primaryKey = 'id';
    public $table = "athkar_categories";
    public $translatedAttributes = ['title'];
    protected $fillable = [
        'tenant_id',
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

        if (in_array($orderby, ['title', 'en_title', 'ar_title'])) {
            $orderby = 'athkar_categories.created_at';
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
            if ($model->translateOrNew('ar')->title) {
                $model->search_title = normalizedArabic($model->translate('ar')->title);
                $model->saveQuietly();
            }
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
