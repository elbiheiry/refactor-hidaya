<?php

namespace Modules\Reciter\Entities;

use Modules\User\Entities\User;
use Illuminate\Database\Eloquent\Model;

class ReciterFollower extends Model
{
    public function reciter()
    {
        return $this->belongsTo(Reciter::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
