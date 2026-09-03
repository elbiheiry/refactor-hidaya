<?php

namespace Modules\Music\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use App\Models\Tenant;
use Modules\Music\Http\Requests\SongRequest;
use App\Lib\VIDEOSTREAM;
use Modules\Music\Entities\{MusicAlbum, Song};
use Modules\Reciter\Entities\Reciter;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Storage};
use Illuminate\View\View;

class SongController extends Controller
{
    public $pageUrl   = "song";
    public $langPath  = "song";
    public $pageTitle = 'Admin | Manage';
    public $Models;
    public $sortable_columns = [
        0 => 'id',
        1 => 'title',
        3 => 'created_at',
    ];

    public function __construct()
    {
        $this->middleware('permission:view-song', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-song', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-song', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-song', ['only' => ['destroy']]);

        $this->Models = new Song();
    }

    private function getAlbumsByTenants(array $tenantIds = [], ?int $selectedAlbumId = null): array
    {
        $tenantIds = collect($tenantIds)
            ->filter(fn($id) => !is_null($id) && $id !== '')
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $selectedAlbumId = $selectedAlbumId ? (int) $selectedAlbumId : null;

        $query = MusicAlbum::withoutGlobalScopes()
            ->with(['translations', 'tenant'])
            ->where(function ($query) use ($selectedAlbumId) {
                $query->where('status', 1);

                if ($selectedAlbumId) {
                    $query->orWhere('id', $selectedAlbumId);
                }
            })
            ->when(!empty($tenantIds), fn($query) => $query->whereIn('tenant_id', $tenantIds))
            ->get();

        return $query
            ->mapWithKeys(function ($album) {
                $title = $album->translate('en')?->title
                    ?? $album->translate(app()->getLocale())?->title
                    ?? $album->translations->first()?->title
                    ?? ('Album #' . $album->id);

                return [$album->id => $title . ' - ' . ($album->tenant->name ?? 'N/A')];
            })
            ->sortBy(fn($title) => $title)
            ->toArray();
    }

    public function albumsByTenant(Request $request)
    {
        $tenantIds = $request->query('tenant_ids', []);
        $selectedAlbumId = (int) $request->query('selected_album_id');

        if (!is_array($tenantIds)) {
            $tenantIds = [$tenantIds];
        }

        if (empty($tenantIds) && $request->query('tenant_id')) {
            $tenantIds = [$request->query('tenant_id')];
        }

        return response()->json($this->getAlbumsByTenants($tenantIds, $selectedAlbumId ?: null));
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $limit            = $request->input('length');
            $start            = $request->input('start');
            $search           = $request['search']['value'];
            $orderby          = $request['order']['0']['column'];
            $order            = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw             = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $totaldata        = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response         = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)
                ->offset($start)
                ->limit($limit)
                ->get();
            if (!$response) {
                $data   = [];
                $paging = [];
            } else {
                $data   = $response;
                $paging = $response;
            }

            $datas = array();
            $i     = 1;
            foreach ($data as $value) {
                $u['DT_RowId']   = $start + $i;
                $u['title']      = $value->title;
                $u['image']      = '<img src="' . $value->image . '" width="80">';
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status']     = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions']    = '<div class="btn-group" role="group" aria-label="User Actions">';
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
                "draw"            => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal"    => intval($totaldata),
                "data"            => $datas,
            ];
            return $return;
        }

        return view("music::admin.{$this->pageUrl}.index", [
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ]);
    }

    public function create(): View
    {
        return view("music::admin.{$this->pageUrl}.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'categories' => $this->getAlbumsByTenants(),
            'reciters'   => Reciter::whereStatus(true)->orderBy('id')->get()->pluck('title', 'id'),
            'regions'    => [],
        ]);
    }

    public function store(SongRequest $request)
    {
        $albumIds = collect($request->input('music_album_id', []))->map(fn($id) => (int) $id)->unique()->values();
        $albums = MusicAlbum::withoutGlobalScopes()
            ->where('status', 1)
            ->whereIn('id', $albumIds)
            ->get(['id', 'tenant_id']);

        abort_if($albums->count() !== $albumIds->count(), 422, 'One or more selected Anasheed albums are invalid.');

        $inputs = $request->except(['music_album_id', 'tenant_ids', 'tenant_id', 'image', 'file']);

        $inputs['reciter_id'] = $request->reciter_id ?? '';
        $inputs['status']     = true;

        if (
            $request->hasFile('image') &&
            in_array($request->file('image')->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])
        ) {
            $inputs['image'] = Storage::put('songs', $request->file('image'));
        }

        if (
            $request->hasFile('file') &&
            in_array(
                $request->file('file')->getClientOriginalExtension(),
                ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'MP4', 'mp4', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg']
            )
        ) {
            $inputs['file'] = Storage::put('songs', $request->file('file'));
            $inputs['type'] = $request->file('file')->getClientOriginalExtension() == 'mp4' ? 'video' : 'audio';

            $audio = new VIDEOSTREAM;
            $audio->load($request->file('file'));
            $inputs['duration'] = $audio->getDuration();
        }

        DB::transaction(function () use ($albums, $inputs) {
            foreach ($albums as $album) {
                $this->Models->create(array_merge($inputs, [
                    'music_album_id' => $album->id,
                    'tenant_id' => $album->tenant_id,
                ]));
            }
        });

        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function edit($id)
    {
        $tenants = Tenant::query()->where('status', 1)->pluck('name', 'id')->toArray();
        $sdata = $this->Models::withoutGlobalScopes()->findOrfail(decrypt($id));
        $selectedTenantIds = [$sdata->tenant_id];
        $selectedAlbumId = (int) $sdata->music_album_id;

        return view("music::admin.{$this->pageUrl}.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata'      => $sdata,
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'categories' => $this->getAlbumsByTenants($selectedTenantIds, $selectedAlbumId),
            'reciters'   => Reciter::whereStatus(true)->orderBy('id')->get()->pluck('title', 'id'),
            'tenants'    => $tenants,
            'selectedTenantIds' => $selectedTenantIds,
        ]);
    }

    public function update(SongRequest $request, $id)
    {
        try {
            $data = $this->Models::withoutGlobalScopes()->findOrFail(decrypt($id));
        } catch (ModelNotFoundException) {
            session()->flash('alert-danger', []);
            return redirect()->back();
        }

        $inputs = $request->all();

        if (
            $request->hasFile('image') &&
            in_array($request->file('image')->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])
        ) {
            $inputs['image'] = Storage::put('songs', $request->file('image'));
        }

        if (
            $request->hasFile('file') &&
            in_array(
                $request->file('file')->getClientOriginalExtension(),
                ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'MP4', 'mp4', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg']
            )
        ) {
            $inputs['file'] = Storage::put('songs', $request->file('file'));
            $inputs['type'] = $request->file('file')->getClientOriginalExtension() == 'mp4' ? 'video' : 'audio';

            $audio = new VIDEOSTREAM;
            $audio->load($request->file('file'));
            $inputs['duration'] = $audio->getDuration();
        }

        $data->update($inputs);
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function show($id)
    {
        return view("music::admin.{$this->pageUrl}.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath'   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'category'   => $this->Models::findOrFail(decrypt($id)),
            'id'         => encrypt($id),
        ]);
    }

    public function updateStatus(Request $request)
    {
        try {
            $data         = $this->Models::findOrFail($request->id);
            $data->status = $request->status;
            $data->save();
            return response([
                'label'  => trans('admin_lang.status_change'),
                'msg'    => trans('admin_lang.status_change_successfully'),
                'status' => 'success',
            ]);
        } catch (ModelNotFoundException) {
            return response([
                'label'  => trans('admin_lang.error'),
                'msg'    => trans('admin_lang.something_went_wrong'),
                'status' => 'failed',
            ]);
        }
    }

    public function destroy($id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
            $data->delete();
            return response([
                'label'  => trans('admin_lang.record_delete'),
                'msg'    => trans("admin_lang.record_delete_success"),
                'status' => 'success',
            ]);
        } catch (ModelNotFoundException) {
            return response([
                'label'  => trans('admin_lang.error'),
                'msg'    => trans('admin_lang.something_went_wrong'),
                'status' => 'failed',
            ]);
        }
    }
}
