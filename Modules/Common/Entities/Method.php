<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Method extends Model
{

    protected $fillable = [
        'name',
        'display_name'
    ];
    protected $primaryKey = 'id';
    public $table = "methods";
}
