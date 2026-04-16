<?php

namespace Modules\Subscription\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Subscription\Http\Requests\Plan\PlanRequest;
use Modules\Subscription\Entities\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;

class PlanController extends Controller
{
    public $pageUrl = "plan";
    public $viewPath = "subscription::plan";
    public $langPath = "plan";
    public $pageTitle = 'Admin | Manage';
    public Plan $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-subscription-plan', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-subscription-plan', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-subscription-plan', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-subscription-plan', ['only' => ['destroy']]);

        $this->Models = new Plan();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'id',
            2 => 'created_at'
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
            $sortable_columns = $this->sortable_columns;
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)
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
                $u['title'] = $value->title;
                // $u['image'] = '<img src="'.$value->image.'" width="80">';
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    // $u['actions'] .= '<a href="javascript:void(0)" 
                    // class="btn btn-xs btn-danger delete-cat" 
                    // title="' . __('admin_lang.delete') . 
                    // '" data-msg="' . __('admin_lang.delete_msg') . 
                    // '" data-route="' . routeUser($this->pageUrl . '.delete', ['id' => encrypt($value->id)]) . 
                    // '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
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
        return view($this->viewPath . '.index', $data);
    }

    public function create(Request $request)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'regions' => []
        ];
        return view($this->viewPath . '.create', $data);
    }

    public function store(PlanRequest $request)
    {
        $input = $request->except([]);
        $message = [
            //'title.required' => trans('validate.title_required'),
            //'image.required' => trans('validate.image_required'),
        ];
        try {
            $data = new $this->Models;

            $input['gcc_amount'] = $request->gcc_amount ?? 0;
            $input['egypt_amount'] = $request->egypt_amount ?? 0;
            $input['other_amount'] = $request->other_amount ?? 0;
            $input['validity'] = $request->validity ?? 0;
            $input['discount'] = $request->discount ?? 0;
            $input['status'] = 1;

            $data->create($input);
            session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function edit($id)
    {
        $id = decrypt($id);

        $datas = $this->Models::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ];
        return view($this->viewPath . '.edit', $data);
    }

    public function update(PlanRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->except([]);
        $message = [
            //'title.required' => trans('validate.title_required'),
        ];

        try {
            $data = $this->Models::where(['id' => $id])->first();
            if (!isset($data)) {
                $data = new $this->Models;
            }
            $input['gcc_amount'] = $request->gcc_amount ?? 0;
            $input['egypt_amount'] = $request->egypt_amount ?? 0;
            $input['other_amount'] = $request->other_amount ?? 0;
            $input['validity'] = $request->validity ?? 0;
            $input['discount'] = $request->discount ?? 0;

            $data->update($input);
            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function show($id)
    {
        $id = decrypt($id);
        $category = $this->Models::findOrFail($id);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'locales' => config('translatable.locales'),
            'id' => encrypt($id),
        ];
        return view($this->viewPath . '.view', $sdata);
    }

    public function updateStatus(Request $request)
    {
        $id = $request->id;
        try {
            $data = $this->Models::findOrFail($id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy(Request $request)
    {
        // $id = decrypt($request->id);
        // try {
        //     $data = $this->Models::findOrFail($id);
        //     $data->delete();
        //     return response(['label'=>trans('admin_lang.record_delete'),'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        // } catch (ModelNotFoundException $e) {
        //     return response(['label'=>trans('admin_lang.error'),'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        // }
    }
}
