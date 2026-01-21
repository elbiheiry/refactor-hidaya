<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;

class ApiLogs extends Model
{
    protected $table = "api_log";

    protected $fillable = [
        'uri',
        'request',
        'user_id',
    ];

    protected $casts = [
        'request' => 'array',
    ];
}
