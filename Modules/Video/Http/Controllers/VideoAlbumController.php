<?php

namespace Modules\Video\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Music\MusicAlbumRequest;
use Modules\Music\Entities\MusicAlbum;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Storage};
use Illuminate\View\View;

class VideoAlbumController extends Controller
{
    public $pageUrl = "video-albums";
    public $langPath = "video-albums";
    public $pageTitle = 'Admin | Manage';
    public MusicAlbum $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-video-album', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-video-album', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-video-album', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-video-album', ['only' => ['destroy']]);

        $this->Models = new MusicAlbum();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_title',
            3 => 'created_at',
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
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)->whereForKids(true)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)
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
                $u['title'] = $value->en_title;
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
        $data = new $this->Models;

        $input['for_kids'] = true;
        $input['status'] = 1;

        if (
            $request->hasFile('image') &&
            in_array(
                $request->file('image')->getClientOriginalExtension(),
                ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF']
            )
        ) {
            $input['image'] = Storage::put('music_album', $request->file('image'));
        }

        $data->create($input);
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function edit($id): View
    {
        return view("video::video-albums.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $this->Models::findOrFail(decrypt($id)),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ]);
    }

    public function update(MusicAlbumRequest $request, $id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
        } catch (ModelNotFoundException) {
            session()->flash('alert-danger', []);
            return redirect()->back();
        }

        $input = $request->all();

        if (
            $request->hasFile('image') &&
            in_array(
                $request->file('image')->getClientOriginalExtension(),
                ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF']
            )
        ) {
            $input['image'] = Storage::put('music_album', $request->file('image'));
        }

        $data->update($input);
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function show($id): View
    {
        return view("video::video-albums.view", [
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

            return response([
                'label' => trans('admin_lang.status_change'),
                'msg' => trans('admin_lang.status_change_successfully'),
                'status' => 'success',
            ]);
        } catch (ModelNotFoundException) {
            return response([
                'label' => trans('admin_lang.error'),
                'msg' => trans('admin_lang.something_went_wrong'),
                'status' => 'failed',
            ]);
        }
    }

    public function destroy(Request $request)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($request->id));
            $data->delete();
            return response([
                'label' => trans('admin_lang.record_delete'),
                'msg' => trans("admin_lang.record_delete_success"),
                'status' => 'success',
            ]);
        } catch (ModelNotFoundException) {
            return response([
                'label' => trans('admin_lang.error'),
                'msg' => trans('admin_lang.something_went_wrong'),
                'status' => 'failed',
            ]);
        }
    }
}
