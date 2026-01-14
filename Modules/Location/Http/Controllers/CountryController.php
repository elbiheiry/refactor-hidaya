<?php

namespace Modules\Location\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Location\Entities\Country;

class CountryController extends Controller
{
    public $pageUrl = "country";
    public $langPath = "country";
    public $pageTitle = 'Admin | Manage';

    public function __construct() {}

    public function index()
    {
        $country = Country::all();

        $data = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            "langPath" => 'country',
            'pagePath' => 'country',
            'country' => $country,
        ];
        return view('location::country.index', $data);
    }

    public function countryStatus(Request $request)
    {
        $id = $request->id;

        $data = Country::findOrFail($id);
        $data->status = $request->status;
        $data->save();
    }
}
