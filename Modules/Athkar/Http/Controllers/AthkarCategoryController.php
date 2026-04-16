<?php

namespace Modules\Athkar\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Modules\Athkar\Http\Requests\AthkarCategoryRequest;
use Modules\Athkar\Services\AthkarService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class AthkarCategoryController extends Controller
{

    public $pageUrl = "athkar_category";
    public $langPath = "athkar_category";
    public $pageTitle = 'Admin | Manage';
    public array $sortable_columns = [];

    public function __construct(private readonly AthkarService $service)
    {
        $this->middleware('permission:view-athkar-category', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-athkar-category', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-athkar-category', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-athkar-category', ['only' => ['destroy']]);

        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_title',
            3 => 'created_at'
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
            $totaldata = $this->service->getCategoriesPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response = $this->service->getCategoriesPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)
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
                $u['image'] = '<img src="' . $value->image . '" width="80">';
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
        return view('athkar::athkar_category.index', $data);
    }

    public function create(Request $request)
    {
        $tenants = Tenant::pluck('name', 'id')->toArray();
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'regions' => [],
            'tenants' => $tenants,
        ];
        return view('athkar::athkar_category.create', $data);
    }

    public function store(AthkarCategoryRequest $request)
    {
        $input = $request->except(['image', 'tenant_ids']);
        $tenantIds = collect($request->input('tenant_ids', [$request->input('tenant_id')]))
            ->filter()->unique()->values()->all();

        try {
            foreach ($tenantIds as $tenantId) {
                $this->service->createCategory(array_merge($input, ['tenant_id' => $tenantId]), $request->file('image'));
            }
            session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', []);
            return redirect()->back();
        }
    }

    public function edit($id)
    {
        $id = decrypt($id);

        $datas = $this->service->findCategoryById($id);
        $tenants = Tenant::pluck('name', 'id')->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'tenants' => $tenants,
        ];
        return view('athkar::athkar_category.edit', $data);
    }

    public function update(AthkarCategoryRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->except('image');
        $input['for_kids'] = isset($input['for_kids']) ? 1 : 0;

        try {
            $this->service->updateCategory($id, $input, $request->file('image'));
            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', []);
            return redirect()->back();
        }
    }

    public function show($id)
    {
        $id = decrypt($id);
        $category = $this->service->findCategoryById($id);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'locales' => config('translatable.locales'),
            'id' => encrypt($id),
        ];
        return view('athkar::athkar_category.view', $sdata);
    }

    public function updateStatus(Request $request)
    {
        $id = $request->id;
        try {
            $this->service->updateCategoryStatus($id, $request->status);
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy($id)
    {
        $id = decrypt($id);

        try {
            $is_exist = \Modules\Athkar\Entities\AthkarSubcategory::where('athkar_category_id', $id)->count();
            if ($is_exist > 0) {
                return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_validation_failed"), 'status' => 'failed']);
            }
            $this->service->deleteCategory($id);
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
