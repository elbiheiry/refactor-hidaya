<?php

namespace Modules\Dua\Entities;

use App\Traits\BelongsToTenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class DuaCategory extends Model implements TranslatableContract
{
    use Translatable, BelongsToTenant;

    protected $hidden = ['translations'];

    protected $primaryKey = 'id';
    public $table = "dua_categories";
    public $translatedAttributes = ['title'];
    protected $fillable = [
        'tenant_id',
        'image',
        'status',
        'for_kids',
        'search_title'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = DuaCategory::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'dua_categories.created_at';
        $order = $order ? $order : 'desc';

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
        return file_checker($value, '');
    }

    public function favorite()
    {
        return $this->hasMany(DuaSubcategoryFavourite::class, 'dua_category_id', 'id')->where('user_id', Auth::user()->id);
    }

    public function subcategory()
    {
        return $this->hasMany(DuaSubcategory::class, 'dua_category_id', 'id');
    }
}

