<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\User\Entities\User;
use Auth;

class Stream extends Model
{
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')->select('id', 'name', 'profile_picture', 'thumb_image', 'station_url');
    }
}
