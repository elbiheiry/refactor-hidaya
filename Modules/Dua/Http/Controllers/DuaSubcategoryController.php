<?php

namespace Modules\Dua\Http\Controllers;

use Modules\Reciter\Entities\Reciter;
use Modules\Dua\Entities\{DuaCategory, DuaSubcategory};
use App\Lib\VIDEOSTREAM;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Modules\Dua\Http\Requests\DuaSubCategoryRequest;
use Illuminate\Support\Facades\{Auth, DB, Storage};
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DuaSubcategoryController extends Controller
{
    public $Models;
    public $pageUrl = "dua_subcategory";
    public $langPath = "dua_subcategory";
    public $pageTitle = 'Admin | Manage';
    public $sortable_columns = [
        0 => 'id',
        1 => 'id',
        3 => 'created_at'
    ];

    public function __construct()
    {
        $this->middleware('permission:view-dua-subcategory', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-dua-subcategory', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-dua-subcategory', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-dua-subcategory', ['only' => ['destroy']]);

        $this->Models = new DuaSubcategory();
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
        $categories = $this->getCategoriesByTenant(null);
        $reciters = Reciter::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->sortBy(fn($v) => $v)
            ->toArray();
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'reciters' => $reciters,
            'categories' => $categories,
        ];
        return view('dua::dua_subcategory.create', $data);
    }

    public function store(DuaSubCategoryRequest $request)
    {
        $categoryIds = collect($request->input('dua_category_id', []))->map(fn($id) => (int) $id)->unique()->values();
        $categories = DuaCategory::withoutGlobalScopes()
            ->where('status', 1)
            ->whereIn('id', $categoryIds)
            ->get(['id', 'tenant_id']);

        abort_if($categories->count() !== $categoryIds->count(), 422, 'One or more selected dua categories are invalid.');

        $input = $request->except(['dua_category_id', 'tenant_id', 'audio']);
        $input['reciter_id'] = $request->reciter_id ?? 0;
        $input['status'] = true;

        if ($request->hasFile('audio')) {
            $extension = $request->file('audio')->getClientOriginalExtension();
            if (in_array($extension, ['mp3', 'wav'])) {
                $input['audio'] = Storage::put('dua_subcategory', $request->file('audio'));
                $input['type'] = 'audio';
            } else if (in_array($extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                $input['audio'] = Storage::put('songs', $request->file('audio'));
                $input['type'] = 'video';
            }
            $audio = new VIDEOSTREAM;
            $audio->load($request->file('audio'));
            $input['duration'] = $audio->getDuration();
        } else {
            $input['type'] = 'text';
            $input['duration'] = 0;
        }

        DB::transaction(function () use ($categories, $input) {
            foreach ($categories as $category) {
                (new $this->Models)->create(array_merge($input, [
                    'dua_category_id' => $category->id,
                    'tenant_id' => $category->tenant_id,
                ]));
            }
        });
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirect(routeUser($this->pageUrl . '.index'));
    }

    public function edit($id)
    {
        $id = decrypt($id);
        $datas = $this->Models::withoutGlobalScopes()->findOrFail($id);
        $selectedTenantId = $datas->tenant_id;
        $categories = $this->getCategoriesByTenant($selectedTenantId);
        $reciters = Reciter::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->sortBy(fn($v) => $v)
            ->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $categories,
            'reciters' => $reciters,
            'selectedTenantId' => $selectedTenantId,
        ];
        return view('dua::dua_subcategory.edit', $data);
    }

    public function categoriesByTenant(Request $request)
    {
        $tenantId = $request->query('tenant_id');
        $categories = $this->getCategoriesByTenant($tenantId);

        return response()->json([
            'status' => true,
            'categories' => $categories,
        ]);
    }

    public function update(DuaSubCategoryRequest $request, $id)
    {
        try {
            $data = $this->Models::withoutGlobalScopes()->findOrFail(decrypt($id));
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', []);
            return redirect()->back();
        }

        $input = $request->all();

        $input['reciter_id'] = $request->reciter_id ?? 0;

        if ($request->hasFile('audio')) {
            $extension = $request->file('audio')->getClientOriginalExtension();
            if (in_array($extension, ['mp3', 'wav'])) {
                $input['audio'] = Storage::put('dua_subcategory', $request->file('audio'));
                $input['type'] = 'audio';
            } else if (in_array($extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                $input['audio'] = Storage::put('songs', $request->file('audio'));
                $input['type'] = 'video';
            }

            $audio = new VIDEOSTREAM;
            $audio->load($request->file('audio'));
            $input['duration'] = $audio->getDuration();
        }

        $data->update($input);
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirect(routeUser($this->pageUrl . '.index'));
    }

    public function show($id)
    {
        return view("dua::dua_subcategory.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => DuaSubcategory::with('category')->findOrFail(decrypt($id)),
            'locales' => config('translatable.locales'),
            'id' => encrypt($id),
        ]);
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

    public function destroy($id)
    {
        $id = decrypt($id);

        try {
            $data = $this->Models::findOrFail($id);
            $data->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    private function getCategoriesByTenant($tenantId)
    {
        $query = DuaCategory::withoutGlobalScopes()
            ->where('status', 1)
            ->with(['translations', 'tenant']);

        if (!empty($tenantId)) {
            $query->where('tenant_id', $tenantId);
        }

        return $query->get()->mapWithKeys(function ($category) {
            $title = $category->translations->firstWhere('locale', 'en')->title ?? '';
            $tenant = $category->tenant->name ?? 'N/A';

            return [$category->id => $title . ' - ' . $tenant];
        })->toArray();
    }
}
