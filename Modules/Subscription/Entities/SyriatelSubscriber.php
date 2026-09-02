<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SyriatelSubscriber extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'syriatel_subscribers';

    protected $fillable = [
        'gsm',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
