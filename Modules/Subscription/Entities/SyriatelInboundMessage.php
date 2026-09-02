<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SyriatelInboundMessage extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'syriatel_inbound_messages';

    protected $fillable = [
        'messageid',
        'shortcode',
        'gsm',
        'message',
        'lang',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
