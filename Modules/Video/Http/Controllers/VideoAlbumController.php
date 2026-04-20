<?php

namespace Modules\Video\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Music\MusicAlbumRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Modules\Music\Services\MusicService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VideoAlbumController extends Controller
{
    public $pageUrl = "video-albums";
    public $langPath = "video-albums";
    public $pageTitle = 'Admin | Manage';

    public array $sortable_columns = [];

    public function __construct(private readonly MusicService $service)
    {
        $this->middleware('permission:view-video-album', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-video-album', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-video-album', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-video-album', ['only' => ['destroy']]);

        $this->sortable_columns = [
            0 => 'id',
            1 => 'title',
            3 => 'created_at',
        ];
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = (int)($request->input('order.0.column', 0));
            $order = strtolower((string)$request->input('order.0.dir', 'desc'));
            $order = in_array($order, ['asc', 'desc'], true) ? $order : 'desc';
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $sortColumn = $sortable_columns[$orderby] ?? 'created_at';
            $totaldata = $this->service->getAlbumsPaginated($limit, $start, $search, $sortColumn, $order)->whereForKids(true)->count();
            $response = $this->service->getAlbumsPaginated($limit, $start, $search, $sortColumn, $order)
                ->whereForKids(true)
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
                "data" => $datas,
            ];
            return $return;
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('video::video-albums.index', $data);
    }

    public function create(): View
    {
        return view("video::video-albums.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'regions' => [],
        ]);
    }

    public function store(MusicAlbumRequest $request)
    {
        $input = $request->all();
        $input['for_kids'] = true;
        $input['status'] = 1;
        $this->service->createAlbum($input, $request->file('image'));
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function edit($id): View
    {
        return view("video::video-albums.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $this->service->findAlbumById(decrypt($id)),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ]);
    }

    public function update(MusicAlbumRequest $request, $id)
    {
        $input = $request->all();
        $this->service->updateAlbum(decrypt($id), $input, $request->file('image'));
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function show($id): View
    {
        return view("video::video-albums.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $this->service->findAlbumById(decrypt($id)),
            'locales' => config('translatable.locales'),
            'id' => encrypt($id),
        ]);
    }

    public function updateStatus(Request $request)
    {
        try {
            $this->service->updateAlbumStatus($request->id, $request->status);
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy(Request $request)
    {
        try {
            $this->service->deleteAlbum(decrypt($request->id));
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
