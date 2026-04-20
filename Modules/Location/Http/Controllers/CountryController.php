<?php

namespace Modules\Location\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Location\Services\LocationService;

class CountryController extends Controller
{
    public $pageUrl = "country";
    public $langPath = "country";
    public $pageTitle = 'Admin | Manage';

    public function __construct(private readonly LocationService $service) {}

    public function index()
    {
        $data = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            "langPath" => 'country',
            'pagePath' => 'country',
            'country' => $this->service->getAllCountries(),
        ];
        return view('location::country.index', $data);
    }

    public function countryStatus(Request $request)
    {
        $this->service->updateCountryStatus($request->id, $request->status);
    }
}
