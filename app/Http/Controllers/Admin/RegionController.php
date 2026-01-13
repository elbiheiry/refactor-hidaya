<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Input;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Config;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Auth;
use App\Models\Country;
use App\Models\Region;

class RegionController extends Controller {

    public $pageUrl = "region";
    public $langPath = "region";
    public $pageTitle = 'Admin | Manage';

    public function __construct() {
        $this->Models = new Region();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'name',
            2 => 'country_name',
        ];
    }

    public function index(Request $request) {
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $role_id = $request->input('role_id');
            $sortable_columns = $this->sortable_columns;
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order, $role_id)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order, $role_id)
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
                $u['DT_RowId'] = $start+$i;
                $u['name'] = $value->name;
                $u['country'] = $value->country_name;
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.delete', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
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
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request) {
        $countries = Country::where('status', 1)->orderBy('name', 'asc')->pluck('name', 'id')->toArray();
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'countries' => $countries,
            'regions' =>[]
        ];
        return view('admin.' . $this->pageUrl . '.create', $data);
    }

    public function store(Request $request) {
        $input = $request->all();
        $message = [
            'name' => 'The name field required.',
            'country_id' => 'The country field required',
        ];
        $validator = Validator::make($input, [
                    "name" => "required|string|distinct|max:100",
                    'country_id' => 'required',
                        ], $message);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {

            try {
                $data = new $this->Models;
                $data->country_id = $input['country_id'];
                $data->name = $input['name'];
                $data->status = 1;
                $data->save();
                $request->session()->flash('alert-success', trans("admin_lang.record_add_success"));
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function edit($id) {
        $id = decrypt($id);

        $datas = $this->Models::where('id', $id)->first();
        $countries = Country::where('status', 1)->orderBy('name', 'asc')->pluck('name', 'id')->toArray();

        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'countries' => $countries,
        ];
        return view('admin.' . $this->pageUrl . '.edit', $data);
    }

    public function update(Request $request, $id) {
        $id = decrypt($id);
        $input = $request->all();
        $message = [
            'name' => 'The name field required.',
            'country_id' => 'The country field required',
        ];
        $validator = Validator::make($input, [
            "name" => "required|string|distinct|max:100",
            'country_id' => 'required',
        ], $message);
        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $data = $this->Models::where(['id' => $id])->first();
                if (!isset($data)) {
                    $data = new $this->Models;
                }
                $data->country_id = $input['country_id'];
                $data->name = $input['name'];
                $data->save();
                $request->session()->flash('alert-success', trans("admin_lang.record_update_success"));
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function updateStatus(Request $request) {
        $id = $request->id;
        try {
            $data = $this->Models::findOrFail($id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => 'Status Change', 'msg' => 'Status change successfully', 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => 'Something Went Wrong.', 'status' => 'failed']);
        }
    }

    public function destroy(Request $request) {
        $id = decrypt($request->id);

        try {
            $data = $this->Models::findOrFail($id);
            $data->delete();
            return response(['label' => 'Record Delete', 'msg' => 'Record delete successfully.', 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => 'Something Went Wrong.', 'status' => 'failed']);
        }
    }

}
