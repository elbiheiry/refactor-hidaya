<?php

namespace Modules\Banner\Entities;

use App\Traits\BelongsToTenant;
use Modules\Common\Entities\MobileScreen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Banner extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $orderby ??= 'created_at';
        $order ??= 'desc';

        return self::query()->orderBy($orderby, $order);
    }

    public function getImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function mobileScreen(): BelongsTo
    {
        return $this->belongsTo(MobileScreen::class);
    }
}
