<?php

namespace Modules\Common\Entities;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Subscription\Entities\Plan;
use Modules\User\Entities\User;

class Transaction extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'plan_id',
        'user_id',
        'status',
        'type',
    ];

    protected $casts = [
        'status' => TransactionStatus::class,
        'type' => TransactionType::class,
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->whereStatus(TransactionStatus::Pending);
    }

    public function scopeToSubscribe(Builder $q): Builder
    {
        return $q->whereType(TransactionType::Subscribe);
    }

    public function markAsCompleted(): void
    {
        $this->update(['status' => TransactionStatus::Completed]);
    }
}
