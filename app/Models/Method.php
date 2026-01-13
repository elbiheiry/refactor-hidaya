<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Method extends Model {
    
    protected $fillable = [
        'name','display_name'
    ];
    protected $primaryKey = 'id';
    public $table = "methods";
    
}