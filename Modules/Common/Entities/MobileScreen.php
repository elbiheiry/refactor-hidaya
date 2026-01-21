<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MobileScreen extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'destination',
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $orderby ??= 'created_at';
        $order ??= 'desc';

        return self::query()
            ->when($search, fn($q) => $q->where('title', 'LIKE', "%{$search}%"))
            ->orderBy($orderby, $order);
    }
}
