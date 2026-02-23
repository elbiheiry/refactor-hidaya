<?php

namespace Modules\Radio\Entities;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Auth;
use Illuminate\Database\Eloquent\Builder;

class TimeSlot extends Model implements TranslatableContract
{
    use Translatable, BelongsToTenant;

    public $translatedAttributes = ['title'];

    protected $primaryKey = 'id';
    public $table = "time_slots";
    //public $timestamps = false;
    protected $fillable = [
        'tenant_id',
        'start_time',
        'end_time'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = TimeSlot::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'time_slots.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('time_slots.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('time_slots.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function scopeCurrentlyActive(Builder $builder): Builder
    {
        return $builder
            ->where(
                fn($where) => $where
                    ->where('start_time', '<=', now()->toTimeString())
                    ->where('end_time', '>', now()->toTimeString())
            );
    }
}
