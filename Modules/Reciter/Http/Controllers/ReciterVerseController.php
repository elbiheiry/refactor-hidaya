<?php

namespace Modules\Reciter\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Lib\VIDEOSTREAM;
use Modules\Quran\Entities\Chapter;
use Modules\Quran\Entities\Verse;
use Modules\Reciter\Entities\Reciter;
use Modules\Reciter\Entities\ReciterVerse;
use Modules\Reciter\Http\Requests\ReciterVerseRequest;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\{Auth, Cache, File, Validator, Storage};

class ReciterVerseController extends Controller
{
    public $pageUrl = "reciter_verse";
    public $langPath = "reciter_verse";
    public $pageTitle = 'Admin | Manage';
    public ReciterVerse $Models;
    public array $sortable_columns = [];
    public array $locales = [];

    public function __construct()
    {
        $this->middleware('permission:view-reciter-verse', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-reciter-verse', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-reciter-verse', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-reciter-verse', ['only' => ['destroy']]);

        $this->Models = new ReciterVerse();
        $this->locales = config('translatable.locales');
        $this->sortable_columns = [
            0 => 'reciter_verses.id',
            1 => 'verses.en_title',
            3 => 'reciter_verses.created_at'
        ];
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $input = $request->all();
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order, $input)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order, $input)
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
                $u['chapter'] = @$value->chapter->translate('en')->title ?? '';
                $u['verse'] = @$value->verse->translate('en')->title ?? '';
                $u['reciter'] = @$value->reciter->translate('en')->title ?? '';
                $fileExt = File::extension($value->file);
                $u['file'] = '<audio controls><source src="' . $value->file . '" type="audio/' . $fileExt . '">Your browser does not support the audio element.</audio>';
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
                        '" data-route="' . routeUser($this->pageUrl . '.delete', ['id' => encrypt($value->id)]) .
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
        } else {
            $chapters = Chapter::with('translations')
                ->get()
                ->pluck('translations', 'id')
                ->map(function ($translations) {
                    return $translations->firstWhere('locale', 'en')->title ?? '';
                })
                ->toArray();
            $reciters = Reciter::with('translations')
                ->get()
                ->pluck('translations', 'id')
                ->map(function ($translations) {
                    return $translations->firstWhere('locale', 'en')->title ?? '';
                })
                ->toArray();
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
            'reciters' => $reciters,
            'chapters' => $chapters,
        ];
        return view('reciter::reciter_verse.index', $data);
    }

    public function create(Request $request)
    {
        $chapters = Chapter::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->toArray();
        $reciters = Reciter::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->toArray();

        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'chapters' => $chapters,
            'reciters' => $reciters,
            'verses' => []
        ];
        return view('reciter::reciter_verse.create', $data);
    }

    public function store(ReciterVerseRequest $request)
    {
        $input = $request->all();
        $message = [];
        try {
            $data = new $this->Models;

            $input['status'] = 1;

            if (!empty($request->file('file'))) {
                $file_extension = $request->file('file')->getClientOriginalExtension();
                $file_size = getimagesize($request->file('file'));
                if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg'])) {
                    $fileNameExtFile = time();
                    $fileName = $fileNameExtFile . '.' . $file_extension;
                    $imagePath = 'verses';
                    $s = Storage::put($imagePath, $request->file('file'));
                    $imagePath = $s;
                    $input['file'] = $imagePath;
                    $input['type'] = 'audio';

                    $audio = new VIDEOSTREAM;
                    $audio->load($request->file('file'));
                    $input['file_duration'] = $audio->getDuration();
                    if (in_array($file_extension, ['MP3', 'mp3'])) {
                        $wavFile = str_replace(".mp3", ".wav", $imagePath);
                        $audio->convertMp3ToWav($wavFile);
                    } elseif (in_array($file_extension, ['WAV', 'wav'])) {
                    }
                } else if (in_array($file_extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                    $fileNameExtFile = time();
                    $fileName = $fileNameExtFile . '.' . $file_extension;
                    $imagePath = 'verses';
                    $s = Storage::put($imagePath, $request->file('file'));
                    $imagePath = $s;
                    $input['file'] = $imagePath;
                    $input['type'] = 'vudio';
                    $audio = new VIDEOSTREAM;
                    $audio->load($request->file('file'));
                    $input['file_duration'] = $audio->getDuration();
                } else {
                    session()->flash('alert-danger', 'Invalid File');
                    return redirect()->back()->withInput();
                }
            }
            if (!empty($request->file('ar_lyrics'))) {
                $file_extension = $request->file('ar_lyrics')->getClientOriginalExtension();
                if (in_array($file_extension, ['lrc', 'LRC'])) {
                    $fileNameExtFile = time();
                    $fileName = $fileNameExtFile . '.' . $file_extension;
                    $imagePath = 'lyrics';
                    $s = Storage::put($imagePath, $request->file('ar_lyrics'));
                    $imagePath = $s;
                    $input['ar_lyrics'] = $imagePath;
                } else {
                    session()->flash('alert-danger', 'Invalid File');
                    $validator = $request->validator->errors()->add('name', ' The ar lyrics must be a file of type: lrc, LRC.');
                    return back()->withInput()->withErrors($validator);
                    return redirect()->back()->withInput();
                }
            } else {
                session()->flash('alert-danger', 'Invalid File');
                return redirect()->back()->withInput();
            }
            $data->create($input);
            session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function getChapterByVerseId(Request $request)
    {
        $html = "<option>" . trans('admin_lang.select_verse') . "</option>";
        $verses = Verse::where('chapter_id', $request->id)->with('translations')->get();
        if (!empty($verses)) {
            foreach ($verses as $verse) {
                $title = $verse->translate('en')->title ?? '';
                $html .= "<option value=" . $verse->id . ">" . $title . "</option>";
            }
        }
        return $html;
    }

    public function edit($id)
    {
        $id = decrypt($id);

        $datas = $this->Models::where('id', $id)->first();
        $chapters = Chapter::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->toArray();
        $reciters = Reciter::where('status', 1)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->toArray();
        $verses = Verse::where('status', 1)->where('chapter_id', $datas->chapter_id)
            ->with('translations')
            ->get()
            ->pluck('translations', 'id')
            ->map(function ($translations) {
                return $translations->firstWhere('locale', 'en')->title ?? '';
            })
            ->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'chapters' => $chapters,
            'reciters' => $reciters,
            'verses' => $verses,
        ];
        return view('reciter::reciter_verse.edit', $data);
    }

    public function update(ReciterVerseRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->all();
        $message = [];
        try {
            $data = $this->Models::where(['id' => $id])->first();
            if (!isset($data)) {
                $data = new $this->Models;
            }

            if (!empty($request->file('file'))) {
                $file_extension = $request->file('file')->getClientOriginalExtension();
                $size = getimagesize($request->file('file'));
                if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg'])) {
                    $fileNameExtFile = time();
                    $fileName = $fileNameExtFile . '.' . $file_extension;
                    $imagePath = 'verses';
                    $s = Storage::put($imagePath, $request->file('file'));
                    $imagePath = $s;
                    $input['file'] = $imagePath;
                    $input['type'] = 'audio';

                    $audio = new VIDEOSTREAM;
                    $audio->load($request->file('file'));
                    $input['file_duration'] = $audio->getDuration();
                    if (in_array($file_extension, ['MP3', 'mp3'])) {
                        $wavFile = str_replace(".mp3", ".wav", $imagePath);
                        $audio->convertMp3ToWav($wavFile);
                    } elseif (in_array($file_extension, ['WAV', 'wav'])) {
                    }
                } else if (in_array($file_extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                    $fileNameExtFile = time();
                    $fileName = $fileNameExtFile . '.' . $file_extension;
                    $imagePath = 'verses';
                    $s = Storage::put($imagePath, $request->file('file'));
                    $imagePath = $s;
                    $input['file'] = $imagePath;
                    $input['type'] = 'video';
                    $audio = new VIDEOSTREAM;
                    $audio->load($request->file('file'));
                    $input['file_duration'] = $audio->getDuration();
                }
            }
            if (!empty($request->file('ar_lyrics'))) {
                $file_extension = $request->file('ar_lyrics')->getClientOriginalExtension();
                if (in_array($file_extension, ['lrc', 'LRC'])) {
                    $fileNameExtFile = time();
                    $fileName = $fileNameExtFile . '.' . $file_extension;
                    $imagePath = 'lyrics';
                    $s = Storage::put($imagePath, $request->file('ar_lyrics'));
                    $imagePath = $s;
                    $input['ar_lyrics'] = $imagePath;
                } else {
                    session()->flash('alert-danger', 'Invalid File');
                    return back()->withInput()->withErrors(['ar_lyrics' => 'The arabic lyrics must be a file of type: lrc, LRC.']);
                }
            }
            $data->update($input);
            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function show(Request $request, $id)
    {
        $id = decrypt($id);
        $category = $this->Models::findOrFail($id);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'id' => encrypt($id),
        ];
        return view('reciter::reciter_verse.view', $sdata);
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
}
