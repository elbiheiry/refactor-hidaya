<?php

namespace Modules\Music\Entities;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Auth;

class SongDuration extends Model
{
    use BelongsToTenant;
}
