<?php

namespace Modules\Music\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\{Auth, Storage};
use App\Lib\AzuraRadio;

class MusicController extends Controller
{
    public $pageUrl = "music";
    public $langPath = "music";
    public $pageTitle = 'Admin | Manage';
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-music', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-music', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-music', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-music', ['only' => ['destroy']]);

        $this->sortable_columns = [
            0 => 'id',
            1 => 'title',
            // 3 => 'created_at'
        ];
    }

    public function index(Request $request)
    {
        $station_id = 7;
        if ($request->ajax()) {
            $draw = $request['draw'];
            $data = AzuraRadio::getSongs($station_id);
            $totaldata = count($data);
            $datas = array();
            $i = 1;
            foreach ($data as $value) {
                $u['DT_RowId'] = $i;
                $u['title'] = $value->title;

                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    // $playlist_url = url('admin/station/'.$station_id.'/playlist/'.$value->id);
                    // $u['actions'] .= '<a href="'.$playlist_url.'" class="btn btn-xs btn-warning" title="Playlist"><i class="fas fa-eye"></i></a>';

                    $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-list" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.delete', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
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
            "langPath" => 'music',
            'pagePath' => 'music',
            'page_title' => 'Admin | Manage ' . ucwords('music'),
            'station_id' => $station_id
        ];
        return view('music::admin.music.index', $data);
    }

    public function create(Request $request)
    {
        $station_id = 7;
        $playlists = AzuraRadio::getPlaylists($station_id);
        $data = [
            "page_title" => "Admin | Manage " . ucwords('music'),
            "langPath" => 'music',
            'pagePath' => 'music',
            'station_id' => $station_id,
            'playlists' => $playlists
        ];
        return view('music::admin.music.create', $data);
    }

    public function store(Request $request)
    {
        $station_id = 7;
        $input = $request->all();
        $message = [];

        $validator = Validator::make($input, [
            "file" => 'required|mimes:application/octet-stream,audio/mpeg,mpga,mp3,wav',

        ], $message);
        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {

                if (!empty($request->file('file'))) {
                    $extension = $request->file('file')->getClientOriginalExtension();
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'chapter';
                    $s = Storage::put($imagePath, $request->file('file'));
                    $imagePath = $s;
                    $full_path = asset($imagePath);
                }

                $img = file_get_contents($full_path);
                $mp3_encoded = base64_encode($img);
                $input['file'] = $mp3_encoded;
                $input['path'] = time() . '.mp3';
                // dd($input);
                $data = AzuraRadio::saveSong($station_id, $input);
                if (isset($input['playlist']) && !empty($input['playlist'])) {
                    AzuraRadio::attachSong($station_id, $data->id, $input);
                }


                session()->flash('alert-success', trans("admin_lang.record_update_success"));
                return redirectRoute('music.index');
            } catch (ModelNotFoundException $e) {
                session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function edit($id)
    {
        $station_id = 7;
        $id = decrypt($id);
        $playlists = AzuraRadio::getPlaylists($station_id);
        $category = AzuraRadio::getSongDetail($station_id, $id);
        // dd($category);
        $attachList = [];
        if ($category->playlists) {
            foreach ($category->playlists as $playlist) {
                $attachList[] = $playlist->id;
            }
        }
        $sdata = [
            'page_title' => 'Admin | Edit  ' . ucwords('music'),
            'langPath' => 'music',
            'pagePath' => 'music',
            'playlists' => $playlists,
            'attachList' => $attachList,
            'category' => $category,
            'station_id' => encrypt($station_id),
        ];
        return view('music::admin.music.edit', $sdata);
    }

    public function update(Request $request, $id)
    {
        $id = decrypt($id);
        $station_id = 7;
        $input = $request->all();
        $message = [];
        $validator = Validator::make($input, [
            "title" => "required|max:255",
            "genre" => "required|max:255",
            "file" => 'nullable|mimes:application/octet-stream,audio/mpeg,mpga,mp3,wav',
        ], $message);
        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                if (!empty($request->file('file'))) {
                    $extension = $request->file('file')->getClientOriginalExtension();
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'chapter';
                    $s = Storage::put($imagePath, ($request->file('file')));
                    $imagePath = $s;
                    $full_path = asset($imagePath);

                    $img = file_get_contents($full_path);
                    $mp3_encoded = base64_encode($img);
                    $input['file'] = $mp3_encoded;
                    $input['path'] = str_replace(" ", "-", $input['title']) . '.mp3';
                }
                AzuraRadio::updateSong($station_id, $id, $input);
                session()->flash('alert-success', trans("admin_lang.record_update_success"));
                return redirectRoute('music.index');
            } catch (ModelNotFoundException $e) {
                session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function show($id)
    {
        $station_id = 7;
        $id = decrypt($id);
        $category = AzuraRadio::getSongDetail($station_id, $id);

        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords('music'),
            'langPath' => 'music',
            'pagePath' => 'music',
            'category' => $category,
            'station_id' => encrypt($station_id),
        ];
        return view('music::admin.music.view', $sdata);
    }

    public function destroy(Request $request)
    {
        $id = decrypt($request->id);
        // dd($id);
        try {
            $station_id = 7;
            AzuraRadio::deleteMusic($station_id, $id);
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
