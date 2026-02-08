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

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->whereRaw('LOWER(cms.en_title) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
                    ->orWhereRaw('LOWER(cms.ar_title) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
                    ->orWhereRaw('LOWER(cms.en_content) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
                    ->orWhereRaw('LOWER(cms.ar_content) ' . 'LIKE ' . '"%' . strtolower($search) . '%"');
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
