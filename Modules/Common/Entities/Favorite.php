<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;
use Auth;
use DB;

class Favorite extends Model
{

    protected $primaryKey = 'id';
    public $table = "favorites";
}
