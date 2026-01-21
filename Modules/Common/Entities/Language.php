<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Auth;

class Language extends Model
{

    protected $primaryKey = 'id';
    public $table = "languages";
}
