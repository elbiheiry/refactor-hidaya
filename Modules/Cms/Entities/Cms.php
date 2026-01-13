<?php

namespace Modules\Cms\Entities;

use Illuminate\Database\Eloquent\Model;

class Cms extends Model
{
    protected $fillable = [
        'en_title',
        'ar_title',
        'fr_title',
        'ur_title',
        'hi_title',
        'id_title',
        'ms_title',
        'tr_title',
        'en_content',
        'ar_content',
        'fr_content',
        'ur_content',
        'hi_content',
        'id_content',
        'ms_content',
        'tr_content',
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
