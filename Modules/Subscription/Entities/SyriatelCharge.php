<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SyriatelCharge extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'syriatel_charges';

    protected $fillable = [
        'transaction_id',
        'response',
    ];

    protected $casts = [
        'response' => 'array',
    ];
}
