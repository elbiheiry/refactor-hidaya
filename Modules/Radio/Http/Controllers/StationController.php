<?php

namespace Modules\Radio\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\{Validator, Auth, Storage};
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Modules\Quran\Entities\Chapter;
use App\Lib\AzuraRadio;

class StationController extends Controller
{
    public $pageUrl = "station";
    public $langPath = "station";
    public $pageTitle = 'Admin | Manage';
    public Chapter $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-radio-station', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-radio-station', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-radio-station', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-radio-station', ['only' => ['destroy']]);

        $this->Models = new Chapter();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'title',
            // 3 => 'created_at'
        ];
    }

    public function index(Request $request)
    {
        $id = 7;
        $category = AzuraRadio::getStationDetail($id);
        $playlists = AzuraRadio::getPlaylists($id);
        $songs = AzuraRadio::getSongs($id);

        // dd(count($playlists));

        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'playlist' => count($playlists),
            'song' => count($songs),
            'id' => encrypt($id),
        ];
        return view('radio::station.view', $sdata);
    }

    public function create(Request $request)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'regions' => []
        ];
        return view('radio::station.create', $data);
    }

    public function store(Request $request)
    {
        $input = $request->all();
        $message = [
            //'title.required' => trans('validate.title_required'),
            //'image.required' => trans('validate.image_required'),
        ];
        $validator = Validator::make($input, [
            "title" => "required|max:250",
        ], $message);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {

                AzuraRadio::createStation($input);

                session()->flash('alert-success', trans("admin_lang.record_add_success"));
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function edit($id)
    {
        $id = decrypt($id);

        $datas = $this->Models::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ];
        return view('radio::station.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $id = decrypt($id);
        $input = $request->all();
        $message = [
            //'title.required' => trans('validate.title_required'),
        ];
        $validator = Validator::make($input, [
            "en_title" => "required|max:255",
            "ar_title" => "required|max:255",
            'profile_picture' => 'nullable|mimes:jpeg,png,jpg',
        ], $message);
        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $data = $this->Models::where(['id' => $id])->first();
                if (!isset($data)) {
                    $data = new $this->Models;
                }
                $data->en_title = $input['en_title'];
                $data->ar_title = $input['ar_title'];
                $data->for_kids = isset($input['for_kids']) ? 1 : 0;
                if (!empty($request->file('image'))) {
                    $extension = $request->file('image')->getClientOriginalExtension();
                    $size = getimagesize($request->file('image'));
                    if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                        $fileNameExt = time();
                        $fileName = $fileNameExt . '.' . $extension;
                        $imagePath = 'chapter';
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
    }

    public function show(Request $request, $id)
    {
        $id = decrypt($id);
        $category = AzuraRadio::getStationDetail($id);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'id' => encrypt($id),
        ];
        return view('radio::station.view', $sdata);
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

    public function destroy(Request $request)
    {
        $id = decrypt($request->id);

        try {
            $data = $this->Models::findOrFail($id);
            $data->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function playLists($station_id, Request $request)
    {
        if ($request->ajax()) {
            $draw = $request['draw'];
            $data = AzuraRadio::getPlaylists($station_id);
            // dd($data);
            $totaldata = count($data);
            $datas = array();
            $i = 1;
            foreach ($data as $value) {
                $u['DT_RowId'] = $i;
                $u['title'] = $value->name;
                // $u['image'] = '<img src="'.$value->image.'" width="80">';
                // $u['created_at'] = $value->created_at->format('M d, Y');
                // $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    // $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    // $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    $playlist_url = url('admin/station/' . $station_id . '/playlist/' . $value->id);
                    $u['actions'] .= '<a href="' . $playlist_url . '" class="btn btn-xs btn-warning" title="Playlist"><i class="fas fa-eye"></i></a>';
                    // $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.delete', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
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
            "langPath" => 'playlist',
            'pagePath' => 'playlist',
            'page_title' => 'Admin | Manage ' . ucwords('playlist'),
            'station_id' => $station_id
        ];
        return view('radio::playlist.index', $data);
    }

    public function playListCreate($station_id, Request $request)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords('playlist'),
            "langPath" => 'playlist',
            'pagePath' => 'playlist',
            'station_id' => $station_id
        ];
        return view('radio::playlist.create', $data);
    }

    public function playListStore($station_id, Request $request)
    {
        $input = $request->all();
        $message = [];
        $validator = Validator::make($input, [
            "title" => "required|max:250",
        ], $message);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {

                AzuraRadio::createPlaylist($station_id, $input);

                session()->flash('alert-success', trans("admin_lang.record_add_success"));
                return redirectRoute('station.playlist', ['station_id' => $station_id]);
            } catch (ModelNotFoundException $e) {
                session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function playlistDetail($station_id, $id)
    {
        $category = AzuraRadio::getPlaylistDetail($station_id, $id);

        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords('playlist'),
            'langPath' => 'playlist',
            'pagePath' => 'playlist',
            'category' => $category,
            'station_id' => encrypt($station_id),
        ];
        return view('radio::playlist.view', $sdata);
    }

    public function musicFiles($station_id, Request $request)
    {
        if ($request->ajax()) {
            $draw = $request['draw'];
            $data = AzuraRadio::getSongs($station_id);
            // dd($data);
            $totaldata = count($data);
            $datas = array();
            $i = 1;
            foreach ($data as $value) {
                $u['DT_RowId'] = $i;
                $u['title'] = $value->title;
                // $u['image'] = '<img src="'.$value->image.'" width="80">';
                // $u['created_at'] = $value->created_at->format('M d, Y');
                // $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    // $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $song_url = url('admin/station/' . encrypt($station_id) . '/file/' . encrypt($value->id));
                    $u['actions'] .= '<a href="' . $song_url . '" class="btn btn-xs btn-warning" title="Songs"><i class="fas fa-eye"></i></a>';

                    $attach_url = url('admin/station/' . encrypt($station_id) . '/link-file/' . encrypt($value->id));
                    $u['actions'] .= '<a href="' . $attach_url . '" class="btn btn-xs btn-success" title="Attach To Playlist"><i class="fas fa-link"></i></a>';
                    // $playlist_url = url('station/'.$value->id.'/playlists');
                    // $u['actions'] .= '<a href="'.$playlist_url.'" class="btn btn-xs btn-success" title="Playlist"><i class="fas fa-list"></i></a>';
                    // $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.delete', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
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
        return view('radio::music.index', $data);
    }

    public function addMusic($station_id)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords('music'),
            "langPath" => 'music',
            'pagePath' => 'music',
            'station_id' => $station_id
        ];
        return view('radio::music.create', $data);
    }

    public function storeMusic($station_id, Request $request)
    {

        $input = $request->all();

        $message = [];
        $validator = Validator::make($input, [
            "title" => "required|max:255",
            "genre" => "required|max:255",
            "path" => "required|max:255",
            'file' => 'required|mimes:application/octet-stream,audio/mpeg,mpga,mp3',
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
                    $full_path = config('app.cdn_url') . $imagePath;
                }

                $img = file_get_contents($full_path);
                $mp3_encoded = base64_encode($img);
                $input['file'] = $mp3_encoded;
                AzuraRadio::saveSong($station_id, $input);

                session()->flash('alert-success', trans("admin_lang.record_update_success"));
                return redirectRoute('station.musicFiles', ['station_id' => $station_id]);
            } catch (ModelNotFoundException $e) {
                session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
        $input = $request->all();
        $message = [];
        $validator = Validator::make($input, [
            "title" => "required|max:250",
        ], $message);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {

                AzuraRadio::createPlaylist($station_id, $input);

                session()->flash('alert-success', trans("admin_lang.record_add_success"));
                return redirectRoute('station.playlist', ['station_id' => $station_id]);
            } catch (ModelNotFoundException $e) {
                session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function attachMusic($station_id, $music_id)
    {
        $station_id = decrypt($station_id);
        $music_id = decrypt($music_id);

        $playlists = AzuraRadio::getPlaylists($station_id);
        $music = AzuraRadio::getSongDetail($station_id, $music_id);
        $linked = [];
        foreach ($music->playlists as $value) {
            $linked[] = $value->id;
        }


        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords('music'),
            'langPath' => 'music',
            'pagePath' => 'music',
            'music' => $music,
            'playlists' => $playlists,
            'station_id' => encrypt($station_id),
            'id' => encrypt($music_id),
            'linked' => $linked
        ];
        return view('radio::music.attach', $sdata);
    }

    public function attachMusicSave($station_id, $id, Request $request)
    {
        $input = $request->all();
        $song_id = $input['music_id'] = decrypt($id);
        $station_id = $input['station_id'] = decrypt($station_id);
        AzuraRadio::attachSong($station_id, $song_id, $input);
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute('station.musicDetail', ['station_id' => encrypt($station_id), 'file_id' => encrypt($song_id)]);
    }

    public function musicDetail($station_id, $music_id)
    {
        $station_id = decrypt($station_id);
        $music_id = decrypt($music_id);
        $category = AzuraRadio::getSongDetail($station_id, $music_id);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords('music'),
            'langPath' => 'music',
            'pagePath' => 'music',
            'category' => $category,
            'station_id' => encrypt($station_id),
            'id' => encrypt($music_id),
        ];
        return view('radio::music.view', $sdata);
    }
}
