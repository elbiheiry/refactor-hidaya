<?php

namespace Modules\Banner\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Modules\Common\Entities\MobileScreen;
use Modules\Banner\Entities\Banner;
use Modules\Banner\Http\Requests\BannerRequest;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Illuminate\Http\{Request, Response};
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\{Storage, Auth};
use Illuminate\Database\Eloquent\ModelNotFoundException;

class BannerController extends Controller
{
    public $pageUrl = "banner";
    public $langPath = "banner";
    public $pageTitle = 'Admin | Manage';
    public Banner $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-banner', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-banner', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-banner', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-banner', ['only' => ['destroy']]);

        $this->Models = new Banner();

        $this->sortable_columns = [
            0 => 'banners.id',
            2 => 'banners.created_at'
        ];
    }

    /**
     * Display a listing of the resource.
     */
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
            return [
                "draw" => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal" => intval($totaldata),
                "data" => $datas
            ];
        }

        return view("banner::index", [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $tenants = Tenant::query()->where('status', 1)->pluck('name', 'id')->toArray();
        return view("banner::create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'screens' => MobileScreen::pluck('title', 'id'),
            'tenants' => $tenants,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BannerRequest $request)
    {
        $tenantIds = collect($request->input('tenant_ids', [$request->input('tenant_id')]))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $imagePath = null;

        if (!$request->hasFile('image')) {
            return redirect()->back()
                ->withErrors(['image' => trans('validation.required', ['attribute' => 'image'])])
                ->withInput();
        }

        if (!in_array(Str::lower($request->file('image')->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])) {
            return redirect()->back()
                ->withErrors(['image' => trans('validation.mimes', ['attribute' => 'image', 'values' => 'jpeg, jpg, png, gif'])])
                ->withInput();
        }

        try {
            $imagePath = Storage::put('banner', $request->file('image'));
        } catch (\Throwable $e) {
            $imagePath = null;
        }

        // Fallback for environments where default disk is unavailable (e.g. local dev with s3 as default).
        if (empty($imagePath)) {
            try {
                $publicPath = Storage::disk('public')->put('banner', $request->file('image'));
                $imagePath = !empty($publicPath) ? Storage::disk('public')->url($publicPath) : null;
            } catch (\Throwable $e) {
                $imagePath = null;
            }
        }

        if (empty($imagePath)) {
            return redirect()->back()
                ->withErrors(['image' => trans('admin_lang.image') . ' upload failed.'])
                ->withInput();
        }

        foreach ($tenantIds as $tenantId) {
            $banner = new $this->Models;
            $banner->tenant_id = $tenantId;
            $banner->status = true;
            $banner->mobile_screen_id = $request->mobile_screen_id;
            $banner->image = $imagePath;
            $banner->save();
        }

        session()->flash('alert-success', trans("admin_lang.record_add_success"));

        return redirectRoute("{$this->pageUrl}.index");
    }

    /**
     * Display the specified resource.
     */
    public function show($id): View
    {
        return view("banner::view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $this->Models::findOrFail(decrypt($id)),
            'id' => encrypt($id),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id): View
    {
        $tenants = Tenant::query()->where('status', 1)->pluck('name', 'id')->toArray();
        return view("banner::edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $this->Models::withoutGlobalScopes()->findOrFail(decrypt($id)),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'screens' => MobileScreen::pluck('title', 'id'),
            'tenants' => $tenants,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function updateStatus(Request $request): Response
    {
        try {
            $data = $this->Models::findOrFail($request->id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => $e->getMessage() . $e->getLine(), 'status' => 'failed']);
        }
    }

    public function update(BannerRequest $request, $id): RedirectResponse
    {
        try {
            $banner = $this->Models::withoutGlobalScopes()->findOrFail(decrypt($id));
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', trans('admin_lang.something_went_wrong'));
            return redirect()->back();
        }

        $banner->tenant_id = $request->tenant_id ?? $banner->tenant_id;
        $banner->mobile_screen_id = $request->mobile_screen_id;

        if ($request->hasFile('image')) {
            if (in_array(Str::lower($request->file('image')->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])) {
                $newPath = null;

                try {
                    $newPath = Storage::put('banner', $request->file('image'));
                } catch (\Throwable $e) {
                    $newPath = null;
                }

                if (empty($newPath)) {
                    try {
                        $publicPath = Storage::disk('public')->put('banner', $request->file('image'));
                        $newPath = !empty($publicPath) ? Storage::disk('public')->url($publicPath) : null;
                    } catch (\Throwable $e) {
                        $newPath = null;
                    }
                }

                if (!empty($newPath)) {
                    $banner->image = $newPath;
                }
            }
        }

        $banner->save();

        session()->flash('alert-success', trans('admin_lang.record_update_success'));
        return redirectRoute("{$this->pageUrl}.index");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
            $data->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
