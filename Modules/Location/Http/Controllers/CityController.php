<?php

namespace Modules\Location\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Modules\Location\Http\Requests\CityRequest;
use Modules\Location\Services\LocationService;

class CityController extends Controller
{
    public $pageUrl = "city";
    public $langPath = "city";
    public $pageTitle = 'Admin | Manage';
    public array $sortable_columns = [];

    public function __construct(private readonly LocationService $service)
    {
        $this->sortable_columns = [
            0 => 'id',
            1 => 'name',
            2 => 'name',
            3 => 'created_at',
        ];
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $role_id = $request->input('role_id');
            $sortable_columns = $this->sortable_columns;
            $totaldata = $this->service->getCitiesPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response = $this->service->getCitiesPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)
                ->offset($start)
                ->limit($limit)
                ->get();
            if (!$response) {
                $data = [];
                $paging = [];
            } else {
                $data = $response;
                $paging = $response;
            }

            $datas = array();
            $i = 1;
            foreach ($data as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['name'] = $value->name;
                $u['country'] = $value->country_name;
                $u['region'] = $value->region_name;
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();

                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.delete', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
                }
                $u['actions'] .= '</div>';
                $datas[] = $u;
                $i++;
                unset($u);
            }
            $return = [
                "draw" => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal" => intval($totaldata),
                "data" => $datas
            ];
            return $return;
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('location::city.index', $data);
    }

    public function create(Request $request)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'countries' => $this->service->getActiveCountriesPluck(),
            'regions' => []
        ];
        return view('location::city.create', $data);
    }

    public function store(CityRequest $request)
    {
        $this->service->createCity($request->all());
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute($this->pageUrl . '.index');
    }

    public function edit($id)
    {
        $datas = $this->service->findCityById(decrypt($id));
        $countries = $this->service->getActiveCountriesPluck();
        $regions = $this->service->getRegionsByCountry($datas->country_id)->pluck('name', 'id')->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'countries' => $countries,
            'regions' => $regions
        ];
        return view('location::city.edit', $data);
    }

    public function update(CityRequest $request, $id)
    {
        $this->service->updateCity(decrypt($id), $request->all());
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute($this->pageUrl . '.index');
    }

    public function updateStatus(Request $request)
    {
        try {
            $this->service->updateCityStatus($request->id, $request->status);
            return response(['label' => 'Status Change', 'msg' => 'Status change successfully', 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => 'Something Went Wrong.', 'status' => 'failed']);
        }
    }

    public function destroy(Request $request)
    {
        try {
            $this->service->deleteCity(decrypt($request->id));
            return response(['label' => 'Record Delete', 'msg' => 'Record delete successfully.', 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => 'Something Went Wrong.', 'status' => 'failed']);
        }
    }

    public function getRegionByCountry(Request $request)
    {
        $html = "<option>" . trans('admin_lang.select_the_region') . "</option>";
        $regions = $this->service->getRegionsByCountry($request->id);
        foreach ($regions as $region) {
            $html .= "<option value=" . $region->id . ">" . $region->name . "</option>";
        }
        return $html;
    }

    public function getRegionByCountryCode(Request $request)
    {
        $country_id = Country::where('sortname', $request->id)->pluck('id')->first();
        $html = "<option>" . trans('admin_lang.select_the_region') . "</option>";
        $regions = Region::where('country_id', $country_id)->orderBy('name')->get();
        if (!empty($regions)) {
            foreach ($regions as $region) {
                $html .= "<option value=" . $region->id . ">" . $region->name . "</option>";
            }
        }
        return $html;
    }

    public function getCityByRegion(Request $request)
    {
        $html = "<option>" . trans('admin_lang.select_the_city') . "</option>";
        $cities = City::where('region_id', $request->id)->orderBy('name')->get();
        if (!empty($cities)) {
            foreach ($cities as $city) {
                $html .= "<option value=" . $city->id . ">" . $city->name . "</option>";
            }
        }
        return $html;
    }
}
