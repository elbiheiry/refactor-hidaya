<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Auth;

class Permission extends Model
{
    public $table = "permissions";
    public $timestamps = false;


    public function getUserPermission()
    {
        return $this->hasOne("Modules\Common\Entities\\Method", 'id', 'method_id');
    }
}
