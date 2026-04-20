<?php

namespace Modules\Cms\Entities;

use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class Cms extends Model implements TranslatableContract
{
    use Translatable;

    public $translatedAttributes = ['title', 'content'];

    protected $fillable = [
        'slug',
        'status'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = Cms::select('cms.*');
        $orderby = $orderby ? $orderby : 'cms.created_at';
        $order = $order ? $order : 'desc';

        if (in_array($orderby, ['title', 'content', 'en_title', 'ar_title', 'en_description', 'ar_description', 'en_content', 'ar_content'])) {
            $orderby = 'cms.created_at';
        }

        if ($search && !empty($search)) {
            $q->whereHas('translations', function ($query) use ($search) {
                $query->where(function ($translationQuery) use ($search) {
                    $translationQuery->where('title', 'LIKE', '%' . $search . '%')
                        ->orWhere('content', 'LIKE', '%' . $search . '%');
                });
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    /**
     * get will get page by slug
     * @param  string $page_slug
     * @return array $page
     */
    public static function get($page_slug)
    {
        return Cms::whereSlug($page_slug)->first();
    }
}
