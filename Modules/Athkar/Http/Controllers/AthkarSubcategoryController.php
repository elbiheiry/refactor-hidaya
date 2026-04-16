<?php

namespace Modules\Athkar\Http\Controllers;

use App\Models\Tenant;
use Modules\Reciter\Entities\Reciter;
use Modules\Athkar\Entities\AthkarCategory;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Modules\Athkar\Http\Requests\AthkarSubCategoryRequest;
use Modules\Athkar\Services\AthkarService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\View\View;

class AthkarSubcategoryController extends Controller
{
    public $pageUrl = "athkar_subcategory";
    public $langPath = "athkar_subcategory";
    public $pageTitle = 'Admin | Manage';
    public $sortable_columns = [
        0 => 'id',
        1 => 'en_title',
        3 => 'created_at'
    ];

    public function __construct(private readonly AthkarService $service)
    {
        $this->middleware('permission:view-athkar-subcategory', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-athkar-subcategory', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-athkar-subcategory', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-athkar-subcategory', ['only' => ['destroy']]);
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
            $totaldata = $this->service->getSubcategoriesPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response = $this->service->getSubcategoriesPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)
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
                $u['category'] = $value->category->title;
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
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
        return view('athkar::athkar_subcategory.index', $data);
    }

    public function create()
    {
        $tenants = Tenant::pluck('name', 'id')->toArray();
        return view("athkar::athkar_subcategory.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'reciters' => Reciter::whereStatus(true)->orderBy('id')->get()->pluck('title', 'id'),
            'categories' => AthkarCategory::whereStatus(true)->orderBy('id')->get()->pluck('title', 'id'),
            'tenants' => $tenants,
        ]);
    }

    public function store(AthkarSubCategoryRequest $request)
    {
        $data = $request->except(['tenant_ids']);
        $tenantIds = collect($request->input('tenant_ids', [$request->input('tenant_id')]))
            ->filter()->unique()->values()->all();
        $data['reciter_id'] = $request->reciter_id ?? 0;
        $data['status'] = true;
        $this->service->createSubcategory($data, $tenantIds, $request->file('audio'));
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function edit($id): View
    {
        $tenants = Tenant::pluck('name', 'id')->toArray();
        return view("athkar::athkar_subcategory.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $this->service->findSubcategoryById(decrypt($id)),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => AthkarCategory::whereStatus(true)->orderBy('id')->get()->pluck('title', 'id'),
            'reciters' => Reciter::whereStatus(true)->orderBy('id')->get()->pluck('title', 'id'),
            'tenants' => $tenants,
        ]);
    }

    public function update(AthkarSubCategoryRequest $request, $id)
    {
        $inputs = $request->all();
        $inputs['reciter_id'] = $request->reciter_id ?? 0;
        $this->service->updateSubcategory(decrypt($id), $inputs, $request->file('audio'));
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function show($id): View
    {
        return view("athkar::athkar_subcategory.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $this->service->findSubcategoryById(decrypt($id)),
            'locales' => config('translatable.locales'),
            'id' => encrypt($id),
        ]);
    }

    public function updateStatus(Request $request)
    {
        try {
            $this->service->updateSubcategoryStatus($request->id, $request->status);
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy($id)
    {
        try {
            $this->service->deleteSubcategory(decrypt($id));
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
