<?php

namespace Modules\Video\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Reciter\Entities\Reciter;
use Modules\Music\Entities\MusicAlbum;
use Modules\Video\Entities\Video;
use Modules\Video\Http\Requests\VideoRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Storage};
use Illuminate\Support\Str;
use Illuminate\View\View;

class VideoController extends Controller
{
    public $pageUrl = "video";
    public $langPath = "video";
    public $pageTitle = 'Admin | Manage';
    public Video $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-video', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-video', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-video', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-video', ['only' => ['destroy']]);

        $this->Models = new Video();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'title',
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
        return view('video::index', $data);
    }

    public function create(): View
    {
        return view("video::create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $this->getAlbums(),
            'reciters' => Reciter::whereStatus(true)->listsTranslations('title')->pluck('title', 'id'),
            'regions' => [],
        ]);
    }

    public function store(VideoRequest $request)
    {
        $albumIds = collect($request->input('music_album_id', []))->map(fn($id) => (int) $id)->unique()->values();
        $albums = MusicAlbum::withoutGlobalScopes()
            ->where('status', 1)
            ->whereIn('id', $albumIds)
            ->get(['id', 'tenant_id']);

        abort_if($albums->count() !== $albumIds->count(), 422, 'One or more selected Anasheed albums are invalid.');

        $inputs = $request->except(['music_album_id', 'tenant_id', 'image', 'file']);

        $inputs['status'] = true;

        if (
            $request->hasFile('image') &&
            in_array(Str::lower($request->file('image')->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])
        ) {
            $inputs['image'] = Storage::put('videos', $request->file('image'));
        }

        if (
            $request->hasFile('file') &&
            in_array(Str::lower($request->file('file')->getClientOriginalExtension()), ['mp4',  'mov', 'wmv',  'avi',  'mkv',  'flv', 'mpeg-2'])
        ) {
            $inputs['file'] = Storage::put('videos', $request->file('file'));
            $inputs['type'] = 'video';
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

    public function edit($id): View
    {
        $record = $this->Models::withoutGlobalScopes()->findOrFail(decrypt($id));
        return view("video::edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $record,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $this->getAlbums([$record->tenant_id], (int) $record->music_album_id),
            'reciters' => Reciter::whereStatus(true)->listsTranslations('title')->pluck('title', 'id'),
        ]);
    }

    public function update(VideoRequest $request, $id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
        } catch (ModelNotFoundException) {
            session()->flash('alert-danger', []);
            return redirect()->back();
        }
        $inputs = $request->except('image', 'file');

        if (
            $request->hasFile('image') &&
            in_array(Str::lower($request->file('image')->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])
        ) {
            $inputs['image'] = Storage::put('videos', $request->file('image'));
        }

        if (
            $request->hasFile('file') &&
            in_array(Str::lower($request->file('file')->getClientOriginalExtension()), ['mp4', 'mov', 'wmv', 'avi', 'mkv', 'mpeg-2', 'flv'])
        ) {
            $inputs['file'] = Storage::put('videos', $request->file('file'));
            $inputs['type'] = 'video';
        }

        if (!empty($inputs['music_album_id'])) {
            $album = MusicAlbum::withoutGlobalScopes()->find($inputs['music_album_id']);
            if ($album) {
                $inputs['tenant_id'] = $album->tenant_id;
            }
        }

        $data->update($inputs);
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function show($id): View
    {
        return view("video::view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $this->Models::findOrFail(decrypt($id)),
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
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    private function getAlbums(array $tenantIds = [], ?int $selectedAlbumId = null): array
    {
        $tenantIds = collect($tenantIds)
            ->filter(fn($id) => !is_null($id) && $id !== '')
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        return MusicAlbum::withoutGlobalScopes()
            ->with(['translations', 'tenant'])
            ->where(function ($query) use ($selectedAlbumId) {
                $query->where('status', 1);

                if ($selectedAlbumId) {
                    $query->orWhere('id', $selectedAlbumId);
                }
            })
            ->when(!empty($tenantIds), fn($query) => $query->whereIn('tenant_id', $tenantIds))
            ->get()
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
}
