<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\User\Entities\User;

class DcbT3Callback extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'dcb_t3_callbacks';

    protected $fillable = [
        'user_id',
        'sourceTransactionId',
        'apiGatewayTransactionId',
        'status',
        'subscription_id',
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
