<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Auth;

class TempSubdua extends Model {
   
    protected $primaryKey = 'id';
    public $table = "temp_subduas";
    
}