<?php

namespace Modules\Radio\Http\Controllers;

use Modules\Reciter\Entities\{Reciter, ReciterChapter, ReciterVerse};
use Modules\Music\Entities\Song;
use Modules\Athkar\Entities\AthkarSubcategory;
use Modules\Radio\Entities\{Playlist, TimeSlot};
use App\Lib\AzuraRadio;
use Illuminate\Http\Request;
use App\Enums\PlaylistModule;
use App\Http\Controllers\Controller;
use App\Http\Requests\PlayList\PlayListRequest;
use App\Jobs\UploadPlaylistAudio;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\{Auth, Blade};
use Illuminate\View\View;
use Modules\Dua\Entities\DuaSubcategory as EntitiesDuaSubcategory;

class PlaylistController extends Controller
{
    public $pageUrl = "playlist";
    public $langPath = "playlist";
    public $pageTitle = 'Admin | Manage';
    public $Models;
    public $week_days = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday'
    ];
    public $sortable_columns = [
        0 => 'id',
        1 => 'en_title',
    ];

    public function __construct()
    {
        $this->middleware('permission:view-radio-playlist', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-radio-playlist', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-radio-playlist', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-radio-playlist', ['only' => ['destroy']]);

        $this->Models = new Playlist();
    }

    public function index(Request $request, $station_id)
    {
        $time_slots = TimeSlot::with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->toArray();
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order, $station_id)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order, $station_id)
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
                $u['time_slot'] = @$time_slots[$value->time_slot_id];
                $u['day'] = @$this->week_days[$value->day];
                $u['created_at'] = $value->created_at->format('M d, Y');
                //$u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.delete', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index', [$station_id]) . '"><i class="fas fa-trash"></i></a>';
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
            'station_id' => $station_id,
        ];
        return view("radio::playlist.index", $data);
    }

    public function create($station_id): View
    {
        return view("radio::playlist.create", [
            "page_title" => "Admin | Manage " . ucwords('playlist'),
            "langPath" => 'playlist',
            'pagePath' => 'playlist',
            'station_id' => $station_id,
            'time_slots' => TimeSlot::get()->pluck('title', 'id'),
            'week_days' => $this->week_days,
            'songs' => [], //Song::where('type','audio')->pluck('en_title','id')->toArray();
            'reciters' => Reciter::whereStatus(true)
                ->with('translations')
                ->get()
                ->pluck('translations', 'id')
                ->map(function ($translations) {
                    return $translations->firstWhere('locale', 'en')->title ?? '';
                }),
        ]);
    }

    public function store(PlayListRequest $request, $station_id)
    {

        if (Playlist::where('day', $request->day)->where('time_slot_id', $request->time_slot_id)->where('station_id', $station_id)->exists()) {
            session()->flash(
                'alert-danger',
                'You already added for that day, please add for another day or update the existing one.'
            );
            return redirect()->back()->withInput();
        }

        $inputs = $request->except([]);
        $data = new $this->Models;

        $inputs['day'] = isset($request->day) ? $request->day : '';
        $inputs['modules'] = $request->collect('data')->pluck('module')->unique()->toArray();
        $inputs['reciters'] = $request->collect('data')->pluck('reciter_id')->unique()->toArray();
        $inputs['station_id'] = $station_id;

        $data = $data->create($inputs);

        foreach ($request->input('data', []) as $object) {
            match (Arr::get($object, 'module')) {
                PlaylistModule::QuranStreaming->value => $data->reciterChapters()->attach(ReciterChapter::find(Arr::get($object, 'item_id'))),
                PlaylistModule::Quran->value => $data->reciterVerses()->attach(ReciterVerse::find(Arr::get($object, 'item_id'))),
                PlaylistModule::Dua->value => $data->duaSubcategories()->attach(EntitiesDuaSubcategory::find(Arr::get($object, 'item_id'))),
                PlaylistModule::Athkar->value => $data->athkarSubcategories()->attach(AthkarSubcategory::find(Arr::get($object, 'item_id'))),
                PlaylistModule::Anasheed->value => $data->songs()->attach(Song::find(Arr::get($object, 'item_id'))),
            };
        }

        $data->station_id = $station_id;

        UploadPlaylistAudio::dispatch($data);

        session()->flash('alert-success', 'Playlist added successfully and will be visible in few minutes.');

        return redirectRoute('playlist.index', ['station_id' => $station_id]);
    }

    public function show($id): View
    {
        return view("radio::playlist.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'playlist' => $this->Models::findOrFail(decrypt($id)),
            'time_slots' => TimeSlot::get()->pluck('title', 'id'),
            'week_days' => $this->week_days,
            'id' => encrypt($id),
        ]);
    }

    public function edit($id): View
    {
        $playlist = $this->Models::with('audio.audio')->findOrFail(decrypt($id));

        return view("radio::playlist.edit", [
            'page_title' => 'Admin | Edit  ' . ucwords('playlist'),
            'langPath' => 'playlist',
            'pagePath' => 'playlist',
            'sdata' => $playlist,
            'time_slots' => TimeSlot::get()->pluck('title', 'id'),
            'week_days' => $this->week_days,
            'reciters' => Reciter::whereStatus(true)
                ->with('translations')
                ->get()
                ->pluck('translations', 'id')
                ->map(function ($translations) {
                    return $translations->firstWhere('locale', 'en')->title ?? '';
                }),
            'playlist_data' => $this->songsData($playlist->reciters, $playlist->modules),
            'station_id' => $playlist->station_id,
        ]);
    }

    public function update(PlayListRequest $request, $id)
    {
        $data = $this->Models::findOrFail(decrypt($id));

        if (Playlist::where('day', $request->day)->where('time_slot_id', $request->time_slot_id)->where('id', '!=', decrypt($id))->where('station_id', $data->station_id)->exists()) {
            session()->flash(
                'alert-danger',
                'You already added for that day, please add for another day or update the existing one.'
            );
            return redirect()->back()->withInput();
        }

        $inputs = $request->except([]);


        $inputs['day'] = isset($request->day) ? $request->day : '';
        $inputs['modules'] = $request->collect('data')->pluck('module')->unique()->toArray();
        $inputs['reciters'] = $request->collect('data')->pluck('reciter_id')->unique()->toArray();

        $data->update($inputs);

        $data->audio()->delete();

        foreach ($request->data as $item) {
            match (Arr::get($item, 'module')) {
                PlaylistModule::QuranStreaming->value => $data->reciterChapters()->attach(ReciterChapter::find(Arr::get($item, 'item_id'))),
                PlaylistModule::Quran->value => $data->reciterVerses()->attach(ReciterVerse::find(Arr::get($item, 'item_id'))),
                PlaylistModule::Dua->value => $data->duaSubcategories()->attach(EntitiesDuaSubcategory::find(Arr::get($item, 'item_id'))),
                PlaylistModule::Athkar->value => $data->athkarSubcategories()->attach(AthkarSubcategory::find(Arr::get($item, 'item_id'))),
                PlaylistModule::Anasheed->value => $data->songs()->attach(Song::find(Arr::get($item, 'item_id'))),
            };
        }

        AzuraRadio::emptyPlaylist($data->station_id, $data->playlist_id);

        UploadPlaylistAudio::dispatch($data);

        session()->flash('alert-success', 'Playlist updated successfully and will be visible in few minutes.');
        return redirectRoute('playlist.index', ['station_id' => $data->station_id]);
    }

    public function destroy($id)
    {
        $playlist = Playlist::findOrFail(decrypt($id));

        // if ($playlist->playlist_id) {
        //     AzuraRadio::deletePlaylist(env('ADMIN_STATION_ID'), $playlist->playlist_id);
        // }

        $playlist->delete();

        return response([
            'label' => trans('admin_lang.record_delete'),
            'msg' => trans("admin_lang.record_delete_success"),
            'status' => 'success',
        ]);
    }

    public function getSongByReciterId(Request $request): string
    {
        return Blade::render('components.songs', ['data' => $this->songsData($request->reciter_id, $request->input('module', []))]);
    }

    protected function songsData($reciter_id, ?array $modules): array
    {
        $data = [];
        $modules ??= [];

        foreach (PlaylistModule::cases() as $case) {
            if (in_array($case->value, $modules)) {
                if ($case == PlaylistModule::QuranStreaming) {
                    $data[$case->value] = ReciterChapter::query()
                        ->select('id', 'chapter_id', 'reciter_id')
                        ->with('chapter:en_title,id', 'reciter:en_title,id')
                        ->whereHas('chapter')
                        ->whereHas('reciter')
                        ->whereType('audio')
                        ->whereIn('reciter_id', $reciter_id)
                        ->orderBy('reciter_id')
                        ->orderBy('chapter_id')
                        ->get()
                        ->mapWithKeys(fn($item) => [$item->id => "{$item->chapter->en_title} ({$item->reciter->en_title})"]);
                }

                if ($case == PlaylistModule::Quran) {
                    $data[$case->value] = ReciterVerse::query()
                        ->select(['id', 'verse_id', 'reciter_id'])
                        ->whereHas('verse')
                        ->whereHas('reciter')
                        ->with('verse:en_title,id', 'reciter:en_title,id')
                        ->whereType('audio')
                        ->whereIn('reciter_id', $reciter_id)
                        ->get()
                        ->mapWithKeys(fn($item) => [$item->id => "{$item->verse->en_title} ({$item->reciter->en_title})"]);
                }

                if ($case == PlaylistModule::Dua) {
                    $duas = EntitiesDuaSubcategory::query()
                        ->select('id', 'reciter_id')
                        ->with(['singer.translations', 'translations'])
                        ->whereType('audio')
                        ->whereHas('singer')
                        ->whereIn('reciter_id', $reciter_id)
                        ->orderBy('reciter_id')
                        ->get();

                    $data[$case->value] = $duas->mapWithKeys(function ($item) {
                        $title = $item->translate('en')->title ?? '';
                        $singerTitle = $item->singer->translate('en')->title ?? '';
                        return [$item->id => "{$title} ({$singerTitle})"];
                    });
                }

                if ($case == PlaylistModule::Athkar) {
                    $data[$case->value] = AthkarSubcategory::query()
                        ->whereType('audio')
                        ->whereNotNull('audio')
                        ->with('translations')
                        ->get()
                        ->pluck('translations', 'id')
                        ->map(function ($translations) {
                            return $translations->firstWhere('locale', 'en')->title ?? '';
                        });
                }

                if ($case == PlaylistModule::Anasheed) {
                    $data[$case->value] = Song::query()
                        ->whereType('audio')
                        ->whereIn('reciter_id', $reciter_id)
                        ->with('translations')
                        ->get()
                        ->pluck('translations', 'id')
                        ->map(function ($translations) {
                            return $translations->firstWhere('locale', 'en')->title ?? '';
                        });
                }
            }
        }

        return $data;
    }

    public function clearSavedData(Request $request)
    {
        // Clear the session data for playlist items
        session()->forget('playlist_items_data');

        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back();
    }
}
