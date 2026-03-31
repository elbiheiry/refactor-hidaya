<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class Plan extends Model implements TranslatableContract
{
    use Translatable;

    public $translatedAttributes = ['title', 'description'];

    protected $fillable = [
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
            ->when($search && !empty($search), function ($q) use ($search) {
                $q->whereHas('translations', function ($q) use ($search) {
                    $q->where('title', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%");
                });
            })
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
