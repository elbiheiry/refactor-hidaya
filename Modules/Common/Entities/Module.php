<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Module extends Model
{

    protected $fillable = [
        'user_id',
        'permission_id',
        'permission',
        'p_add',
        'p_edit',
        'p_delete',
        'p_view'
    ];
    protected $primaryKey = 'id';
    public $table = "modules";
}
