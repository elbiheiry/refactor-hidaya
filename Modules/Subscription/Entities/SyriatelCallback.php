<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\User\Entities\User;

class SyriatelCallback extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'syriatel_callbacks';

    protected $fillable = [
        'user_id',
        'gsm',
        'msisdn',
        'action',
        'service',
        'res',
        'transactionId',
        'voucherID',
        'status',
        'reason',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
