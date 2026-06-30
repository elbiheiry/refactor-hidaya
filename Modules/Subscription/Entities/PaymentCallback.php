<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\User\Entities\User;

class PaymentCallback extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'payment_callbacks';

    protected $fillable = [
        'user_id',
        'operator',
        'operator_transaction_id',
        'merchant_reference',
        'status',
        'amount',
        'currency',
        'msisdn',
        'signature',
        'raw_payload',
    ];

    protected $casts = [
        'raw_payload' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
