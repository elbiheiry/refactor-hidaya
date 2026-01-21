<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

class Plan extends Model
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
        'en_description',
        'ar_description',
        'fr_description',
        'ur_description',
        'hi_description',
        'id_description',
        'ms_description',
        'tr_description',
        'status',
        'validity',
        'gcc_amount',
        'egypt_amount',
        'other_amount',
        'discount',
        'google_product_id',
        'apple_product_id'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null): Builder
    {
        return $this->query()
            ->whereAny(['en_title', 'ar_title', 'en_description', 'ar_description'], 'LIKE', "%{$search}%")
            ->orderBy($orderby ?? 'created_at', $order ?? 'desc');
    }

    public function purchase(): HasOne
    {
        return $this->hasOne(PlanPurchase::class, 'plan_id')
            ->where('user_id', Auth::id())
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now());
    }
}
