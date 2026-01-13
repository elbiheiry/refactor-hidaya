<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Auth;

class City extends Model {
   
    protected $primaryKey = 'id';
    public $table = "cities";
    public $timestamps = false;

    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = City::select('cities.*','countries.name as country_name','regions.name as region_name')
                ->leftJoin('countries', 'countries.id', '=', 'cities.country_id')
                ->leftJoin('regions', 'regions.id', '=', 'cities.region_id');
                //->whereIn('cities.status',[0,1]);
        
        $orderby = $orderby ? $orderby : 'created_at';
        $order = $order ? $order : 'desc';
        if ($search && !empty($search)) {
            $q->whereRaw('LOWER(countries.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
              ->orWhereRaw('LOWER(cities.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
              ->orWhereRaw('LOWER(regions.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"');
        }
        $response = $q->orderBy($orderby, $order);
        return $response;
    }  

}