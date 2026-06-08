<?php

namespace Modules\AlbumBanner\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\AlbumBanner\Http\Requests\AlbumBannerRequest;
use Modules\AlbumBanner\Entities\AlbumBanner;
use Modules\Music\Entities\MusicAlbum;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\{Auth, Storage};

class AlbumBannerController extends Controller
{
    public $pageUrl = "album_banner";
    public $langPath = "top_pic";
    public $pageTitle = 'Admin | Manage';
    public string $modelClass = AlbumBanner::class;
    public array $sortable_columns = [];


    public function __construct()
    {
        $this->middleware('permission:view-album-banner', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-album-banner', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-album-banner', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-album-banner', ['only' => ['destroy']]);

        $this->sortable_columns = [
            0 => 'album_banners.id',
            1 => 'mat.title',
            3 => 'album_banners.created_at'
        ];
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $model = new $this->modelClass;
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $totaldata = $model->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response = $model->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)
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
            // echo "<pre>";
            // print_r($data);exit;
            foreach ($data as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['title'] = $value->album_title ?? '';
                $u['image'] = '<img src="' . $value->image . '" width="80">';
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" 
                    class="btn btn-xs btn-danger delete-cat" 
                    title="' . __('admin_lang.delete') .
                        '" data-msg="' . __('admin_lang.delete_msg') .
                        '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) .
                        '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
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
        return view('albumbanner::index', $data);
    }

    private function getAlbumsByTenant(?int $tenantId): array
    {
        if (!$tenantId) {
            return [];
        }

        return MusicAlbum::withoutGlobalScopes()
            ->where('status', 1)
            ->where('tenant_id', $tenantId)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(fn($t) => $t->firstWhere('locale', 'en')->title ?? '')
            ->sortBy(fn($v) => $v)
            ->toArray();
    }

    public function albumsByTenant(Request $request)
    {
        $tenantId = (int) $request->query('tenant_id');
        if (!$tenantId) {
            return response()->json([]);
        }

        return response()->json($this->getAlbumsByTenant($tenantId));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $selectedTenantId = app('tenant')->id ?? null;
        $categories = $this->getAlbumsByTenant($selectedTenantId);
        $tenants = Tenant::query()->where('status', 1)->orderBy('name')->pluck('name', 'id')->toArray();

        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $categories,
            'tenants' => $tenants,
            'selectedTenantId' => $selectedTenantId,
            'regions' => []
        ];
        return view('albumbanner::create', $data);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(AlbumBannerRequest $request)
    {
        $input = $request->validated();
        $message = [
            //'title.required' => trans('validate.title_required'),
            //'image.required' => trans('validate.image_required'),
        ];

        try {
            $data = new $this->modelClass;
            $data->tenant_id = $input['tenant_id'];
            $data->music_album_id = $input['music_album_id'];
            $data->status = 1;
            if (!empty($request->file('image'))) {
                $extension = $request->file('image')->getClientOriginalExtension();
                $size = getimagesize($request->file('image'));
                if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'album_banner';
                    $s = Storage::put($imagePath, $request->file('image'));
                    $data->image = $s;
                }
            }
            $data->save();
            session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $id = decrypt($id);
        $category = ($this->modelClass)::findOrFail($id);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'id' => encrypt($id),
        ];
        return view('albumbanner::view', $sdata);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $id = decrypt($id);

        $datas = ($this->modelClass)::where('id', $id)->first();
        $selectedTenantId = $datas->tenant_id
            ?? MusicAlbum::withoutGlobalScopes()->where('id', $datas->music_album_id)->value('tenant_id')
            ?? (app('tenant')->id ?? null);
        $categories = $this->getAlbumsByTenant($selectedTenantId);
        $tenants = Tenant::query()->where('status', 1)->orderBy('name')->pluck('name', 'id')->toArray();

        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $categories,
            'tenants' => $tenants,
            'selectedTenantId' => $selectedTenantId,
        ];
        return view('albumbanner::edit', $data);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function updateStatus(Request $request)
    {
        $id = $request->id;
        try {
            $data = ($this->modelClass)::findOrFail($id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => $e->getMessage() . $e->getLine(), 'status' => 'failed']);
        }
    }
    public function update(AlbumBannerRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->validated();
        $message = [
            //'title.required' => trans('validate.title_required'),
        ];

        try {
            $data = ($this->modelClass)::where(['id' => $id])->first();
            if (!isset($data)) {
                $data = new $this->modelClass;
            }
            $data->tenant_id = $input['tenant_id'];
            $data->music_album_id = $input['music_album_id'];
            if (!empty($request->file('image'))) {
                $extension = $request->file('image')->getClientOriginalExtension();
                $size = getimagesize($request->file('image'));
                if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'album_banner';
                    $s = Storage::put($imagePath, $request->file('image'));
                    $data->image = $s;
                }
            }
            $data->save();
            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $id = decrypt($id);
        try {
            $data = ($this->modelClass)::findOrFail($id);
            $data->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
