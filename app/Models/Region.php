<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Auth;
use App\Models\Region;

class Region extends Model {
   
    protected $primaryKey = 'id';
    public $table = "regions";
    public $timestamps = false;

    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = Region::select('regions.*','countries.name as country_name')
        ->leftJoin('countries', 'countries.id', '=', 'regions.country_id');
        
        $orderby = $orderby ? $orderby : 'regions.name';
        $order = $order ? $order : 'asc';
        if ($search && !empty($search)) {
            $q->whereRaw('LOWER(countries.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
            ->orWhereRaw('LOWER(regions.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"');
        }
        $response = $q->orderBy($orderby, $order);
        return $response;
    }
}