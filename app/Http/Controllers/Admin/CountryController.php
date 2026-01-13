<?php
namespace App\Http\Controllers\Admin;
use App\Models\Permission;
use App\Models\PermissionRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Input;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Config;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Storage,DB;
use App\Models\Country;

class CountryController extends Controller {
    
    public $pageUrl="country";
    public $langPath="country";
    public $pageTitle='Admin | Manage';
        
    public function __construct() {
        
    }
    
    public function index()
    {
        $country = Country::all();
        
        $data = [
            'page_title' => 'Admin | Manage  '.ucwords($this->pageUrl),
            "langPath" => 'country',
            'pagePath'=> 'country',
            'country' => $country,
        ];
         return view('admin.'.$this->pageUrl.'.index',$data);

    }

    public function countryStatus(Request $request)
    {
        $id = $request->id;
           
        $data = Country::findOrFail($id);
        $data->status=$request->status;
        $data->save();  
    }

    
}