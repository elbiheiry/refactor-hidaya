<?php

namespace Modules\Faq\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Faq extends Model
{

    protected $primaryKey = 'id';
    protected $table = "faqs";

    protected $fillable = [
        'en_title',
        'ar_title',
        'fr_title',
        'ur_title',
        'hi_title',
        'id_title',
        'ms_title',
        'tr_title',
        'en_description',
        'ar_description',
        'fr_description',
        'ur_description',
        'hi_description',
        'id_description',
        'ms_description',
        'tr_description'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = Faq::select('faqs.*');
        $orderby = $orderby ? $orderby : 'faqs.created_at';
        $order = $order ? $order : 'desc';

        $locale = app()->getLocale();
        $titleColumn = $locale . '_title';

        if (!Schema::hasColumn('faqs', $titleColumn)) {
            $titleColumn = 'en_title';
        }

        if ($orderby === 'title') {
            $orderby = 'faqs.' . $titleColumn;
        }

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $locale = app()->getLocale();
                $titleColumn = $locale . '_title';

                if (!Schema::hasColumn('faqs', $titleColumn)) {
                    $titleColumn = 'en_title';
                }

                $query->whereRaw('LOWER(faqs.' . $titleColumn . ') LIKE ?', ['%' . strtolower($search) . '%']);
            });
        }
        $response = $q->orderBy($orderby, $order);
        return $response;
    }
}
