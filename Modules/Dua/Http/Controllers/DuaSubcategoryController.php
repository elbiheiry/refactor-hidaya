<?php

namespace Modules\Dua\Http\Controllers;

use App\Models\Tenant;
use Modules\Reciter\Entities\Reciter;
use Modules\Dua\Entities\{DuaCategory, DuaSubcategory};
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Modules\Dua\Http\Requests\DuaSubCategoryRequest;
use Modules\Dua\Services\DuaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DuaSubcategoryController extends Controller
{
    public $pageUrl = "dua_subcategory";
    public $langPath = "dua_subcategory";
    public $pageTitle = 'Admin | Manage';
    public $sortable_columns = [
        0 => 'id',
        1 => 'id',
        3 => 'created_at'
    ];

    public function __construct(private readonly DuaService $service)
    {
        $this->middleware('permission:view-dua-subcategory', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-dua-subcategory', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-dua-subcategory', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-dua-subcategory', ['only' => ['destroy']]);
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
                $u['title'] = $value->translate('en')->title ?? '';
                $u['category'] = isset($value->category) ? ($value->category->translate('en')->title ?? 'N/A') : 'N/A';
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
        return view('dua::dua_subcategory.index', $data);
    }

    public function create(Request $request)
    {
        $categories = DuaCategory::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->toArray();
        $reciters = Reciter::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->sortBy(fn($v) => $v)
            ->toArray();
        $tenants = Tenant::pluck('name', 'id')->toArray();
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'reciters' => $reciters,
            'categories' => $categories,
            'tenants' => $tenants,
        ];
        return view('dua::dua_subcategory.create', $data);
    }

    public function store(DuaSubCategoryRequest $request)
    {
        $input = $request->all();
        $input['reciter_id'] = $request->reciter_id ?? 0;
        $input['status'] = true;
        $this->service->createSubcategory($input, $request->file('audio'));
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirect(routeUser($this->pageUrl . '.index'));
    }

    public function edit($id)
    {
        $id = decrypt($id);
        $categories = DuaCategory::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->toArray();
        $datas = $this->service->findSubcategoryById($id);
        $reciters = Reciter::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->sortBy(fn($v) => $v)
            ->toArray();
        $tenants = Tenant::pluck('name', 'id')->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $categories,
            'reciters' => $reciters,
            'tenants' => $tenants,
        ];
        return view('dua::dua_subcategory.edit', $data);
    }

    public function update(DuaSubCategoryRequest $request, $id)
    {
        $input = $request->all();
        $input['reciter_id'] = $request->reciter_id ?? 0;
        $this->service->updateSubcategory(decrypt($id), $input, $request->file('audio'));
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirect(routeUser($this->pageUrl . '.index'));
    }

    public function show($id)
    {
        return view("dua::dua_subcategory.view", [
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
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
