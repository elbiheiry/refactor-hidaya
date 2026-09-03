<?php

namespace Modules\Athkar\Http\Controllers;

use Modules\Reciter\Entities\Reciter;
use Modules\Athkar\Entities\{AthkarCategory, AthkarSubcategory};
use App\Lib\VIDEOSTREAM;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Modules\Athkar\Http\Requests\AthkarSubCategoryRequest;
use Illuminate\Support\Facades\{Auth, DB, Storage};
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\View\View;

class AthkarSubcategoryController extends Controller
{
    public $pageUrl = "athkar_subcategory";
    public $langPath = "athkar_subcategory";
    public $pageTitle = 'Admin | Manage';
    public $Models;
    public $sortable_columns = [
        0 => 'id',
        1 => 'title',
        3 => 'created_at'
    ];

    public function __construct()
    {
        $this->middleware('permission:view-athkar-subcategory', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-athkar-subcategory', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-athkar-subcategory', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-athkar-subcategory', ['only' => ['destroy']]);

        $this->Models = new AthkarSubcategory();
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
                $u['category'] = $value->category?->title ?? 'N/A';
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
        return view("athkar::athkar_subcategory.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'reciters' => Reciter::whereStatus(true)->orderBy('id')->get()->pluck('title', 'id'),
            'categories' => $this->getCategoriesByTenants(),
        ]);
    }

    public function store(AthkarSubCategoryRequest $request)
    {
        $categoryIds = collect($request->input('athkar_category_id', []))->map(fn($id) => (int) $id)->unique()->values();
        $categories = AthkarCategory::withoutGlobalScopes()
            ->where('status', 1)
            ->whereIn('id', $categoryIds)
            ->get(['id', 'tenant_id']);

        abort_if($categories->count() !== $categoryIds->count(), 422, 'One or more selected athkar categories are invalid.');

        $data = $request->except(['athkar_category_id', 'tenant_id', 'audio']);

        $data['reciter_id'] = $request->reciter_id ?? 0;
        $data['status'] = true;

        if ($request->hasFile('audio')) {
            $extension = $request->file('audio')->getClientOriginalExtension();
            if (in_array($extension, ['mp3', 'wav'])) {
                $data['audio'] = Storage::put('athkar_subcategory', $request->file('audio'));
                $data['type'] = 'audio';
            } else if (in_array($extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                $data['audio'] = Storage::put('athkar_subcategory', $request->file('audio'));
                $data['type'] = 'video';
            }
            $audio = new VIDEOSTREAM;
            $audio->load($request->file('audio'));
            $data['duration'] = $audio->getDuration();
        } else {
            $data['type'] = 'text';
            $data['duration'] = 0;
        }

        DB::transaction(function () use ($categories, $data) {
            foreach ($categories as $category) {
                (new AthkarSubcategory)->create(array_merge($data, [
                    'athkar_category_id' => $category->id,
                    'tenant_id' => $category->tenant_id,
                ]));
            }
        });

        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function edit($id): View
    {
        $record = $this->Models::withoutGlobalScopes()->findOrFail(decrypt($id));
        $selectedTenantId = $record->tenant_id;
        return view("athkar::athkar_subcategory.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $record,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $this->getCategoriesByTenants([$selectedTenantId]),
            'reciters' => Reciter::whereStatus(true)->orderBy('id')->get()->pluck('title', 'id'),
            'selectedTenantId' => $selectedTenantId,
        ]);
    }

    public function categoriesByTenant(Request $request)
    {
        $tenantIds = $request->query('tenant_ids', []);
        if (!is_array($tenantIds)) {
            $tenantIds = array_filter([$request->query('tenant_id')]);
        }

        $categories = $this->getCategoriesByTenants($tenantIds);

        return response()->json([
            'status' => true,
            'categories' => $categories,
        ]);
    }

    public function update(AthkarSubCategoryRequest $request, $id)
    {
        try {
            $data = $this->Models::withoutGlobalScopes()->findOrFail(decrypt($id));
        } catch (ModelNotFoundException) {
            session()->flash('alert-danger', []);
            return redirect()->back();
        }
        $inputs = $request->all();

        $inputs['reciter_id'] = $request->reciter_id ?? 0;

        if ($request->hasFile('audio')) {
            $extension = $request->file('audio')->getClientOriginalExtension();
            if (in_array($extension, ['mp3', 'wav'])) {
                $inputs['audio'] = Storage::put('athkar_subcategory', $request->file('audio'));
                $inputs['type'] = 'audio';
            } else if (in_array($extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                $inputs['audio'] = Storage::put('athkar_subcategory', $request->file('audio'));
                $inputs['type'] = 'video';
            }

            $audio = new VIDEOSTREAM;
            $audio->load($request->file('audio'));
            $inputs['duration'] = $audio->getDuration();
        }

        $data->update($inputs);
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function show($id): View
    {
        return view("athkar::athkar_subcategory.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $this->Models::with('category')->findOrFail(decrypt($id)),
            'locales' => config('translatable.locales'),
            'id' => encrypt($id),
        ]);
    }

    public function updateStatus(Request $request)
    {
        try {
            $data = $this->Models::findOrFail($request->id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy($id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
            $data->delete();
            return response([
                'label' => trans('admin_lang.record_delete'),
                'msg' => trans("admin_lang.record_delete_success"),
                'status' => 'success'
            ]);
        } catch (ModelNotFoundException) {
            return response([
                'label' => trans('admin_lang.error'),
                'msg' => trans('admin_lang.something_went_wrong'),
                'status' => 'failed'
            ]);
        }
    }

    private function getCategoriesByTenants(array $tenantIds = [])
    {
        $query = AthkarCategory::withoutGlobalScopes()->whereStatus(true)->with('tenant')->orderBy('id');

        $tenantIds = collect($tenantIds)
            ->filter()
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (!empty($tenantIds)) {
            $query->whereIn('tenant_id', $tenantIds);
        }

        return $query->get()->mapWithKeys(function ($category) {
            return [$category->id => $category->title . ' - ' . ($category->tenant->name ?? 'N/A')];
        });
    }
}
