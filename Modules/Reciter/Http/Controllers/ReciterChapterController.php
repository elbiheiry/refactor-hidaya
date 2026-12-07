<?php

namespace Modules\Reciter\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Lib\VIDEOSTREAM;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Lib\PushNotification;
use Modules\Quran\Entities\Chapter;
use Modules\Quran\Entities\Verse;
use Modules\Reciter\Entities\Reciter;
use Modules\Reciter\Entities\ReciterChapter;
use Modules\Reciter\Http\Requests\ReciterChapterRequest;
use Modules\User\Entities\User;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\{Auth, File, Storage};
use Illuminate\Validation\ValidationException;

class ReciterChapterController extends Controller
{
    public $pageUrl = "reciter_chapter";
    public $langPath = "reciter_chapter";
    public $pageTitle = 'Admin | Manage';
    public ReciterChapter $Models;
    public array $sortable_columns = [];
    public array $locales = [];

    public function __construct()
    {
        $this->middleware('permission:view-reciter-chapter', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-reciter-chapter', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-reciter-chapter', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-reciter-chapter', ['only' => ['destroy']]);

        $this->Models = new ReciterChapter();
        $this->locales = config('translatable.locales');
        $this->sortable_columns = [
            0 => 'reciter_chapters.id',
            1 => 'reciter_chapters.id',
            2 => 'reciter_chapters.id',
            3 => 'reciter_chapters.created_at'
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
            $sortColumn = $sortable_columns[$orderby] ?? 'reciter_chapters.created_at';
            $sortDirection = in_array($order, ['asc', 'desc'], true) ? $order : 'desc';
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortColumn, $sortDirection, $input)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortColumn, $sortDirection, $input)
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
                $u['chapter'] = ($value->chapter ? ($value->chapter->translate('en')?->title ?? '-') : '-');
                $u['reciter'] = ($value->reciter ? ($value->reciter->translate('en')?->title ?? '-') : '-');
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
            $chapters = Chapter::with('translations')->get()->pluck('translations', 'id')->map(fn($t) => $t->firstWhere('locale', 'en')?->title ?? '')->sortBy(fn($v) => $v)->toArray();
            $reciters = Reciter::with('translations')->get()->pluck('translations', 'id')->map(fn($t) => $t->firstWhere('locale', 'en')?->title ?? '')->sortBy(fn($v) => $v)->toArray();
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
            'reciters' => $reciters,
            'chapters' => $chapters,
        ];
        return view('reciter::reciter_chapter.index', $data);
    }

    public function create(Request $request)
    {
        $chapters = Chapter::where('status', 1)->with('translations')->get()->pluck('translations', 'id')->map(fn($t) => $t->firstWhere('locale', 'en')?->title ?? '')->sortBy(fn($v) => $v)->toArray();
        $reciters = Reciter::where('status', 1)->with('translations')->get()->pluck('translations', 'id')->map(fn($t) => $t->firstWhere('locale', 'en')?->title ?? '')->sortBy(fn($v) => $v)->toArray();

        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'chapters' => $chapters,
            'reciters' => $reciters,
            'verses' => []
        ];
        return view('reciter::reciter_chapter.create', $data);
    }

    public function store(ReciterChapterRequest $request)
    {
        $input = $request->all();
        $message = [];

        try {
            $data = new $this->Models;

            $input['status'] = 1;

            if (!empty($request->file('file'))) {
                $file_extension = $request->file('file')->getClientOriginalExtension();
                if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg'])) {
                    $fileNameExtFile = time();
                    $fileName = $fileNameExtFile . '.' . $file_extension;
                    $imagePath = 'verses';
                    $s = Storage::put($imagePath, $request->file('file'));
                    if ($s === false) {
                        throw ValidationException::withMessages(['file' => 'The file could not be uploaded. Please try again.']);
                    }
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
                    if ($s === false) {
                        throw ValidationException::withMessages(['file' => 'The file could not be uploaded. Please try again.']);
                    }
                    $imagePath = $s;
                    $input['file'] = $imagePath;
                    $input['type'] = 'video';
                    $audio = new VIDEOSTREAM;
                    $audio->load($request->file('file'));
                    $input['file_duration'] = $audio->getDuration();
                } else {
                    session()->flash('alert-danger', 'Invalid File');
                    return redirect()->back()->withInput();
                }
            }
            foreach ($this->locales as $key => $locale) {
                if (!empty($request->file($locale . '_lyrics'))) {
                    $file_extension = $request->file($locale . '_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension, ['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file($locale . '_lyrics'));
                        $imagePath = $s;
                        $input[$locale . '_lyrics'] = $imagePath;
                        $content = file_get_contents(config('app.cdn_url') . $imagePath);
                        $input[$locale . '_lyrics_time'] = getTimeByLyrics($content);
                    } else {
                        session()->flash('alert-danger', 'Invalid File');
                        $validator = $request->validator->errors()->add('name', ' The en lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                    }
                } else {
                    session()->flash('alert-danger', 'Invalid File');
                    return redirect()->back()->withInput();
                }
            }
            $data->create($input);
            session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function edit($id)
    {
        $id = decrypt($id);

        $datas = $this->Models::where('id', $id)->first();
        $chapters = Chapter::where('status', 1)->with('translations')->get()->pluck('translations', 'id')->map(fn($t) => $t->firstWhere('locale', 'en')?->title ?? '')->sortBy(fn($v) => $v)->toArray();
        $reciters = Reciter::where('status', 1)->with('translations')->get()->pluck('translations', 'id')->map(fn($t) => $t->firstWhere('locale', 'en')?->title ?? '')->sortBy(fn($v) => $v)->toArray();
        $verses = Verse::where('status', 1)->where('chapter_id', $datas->chapter_id)->with('translations')->get()->pluck('translations', 'id')->map(fn($t) => $t->firstWhere('locale', 'en')?->title ?? '')->sortBy(fn($v) => $v)->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'chapters' => $chapters,
            'reciters' => $reciters,
            'verses' => $verses,
        ];
        return view('reciter::reciter_chapter.edit', $data);
    }

    public function update(ReciterChapterRequest $request, $id)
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
                if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg'])) {
                    $fileNameExtFile = time();
                    $fileName = $fileNameExtFile . '.' . $file_extension;
                    $imagePath = 'verses';
                    $s = Storage::put($imagePath, ($request->file('file')));
                    if ($s === false) {
                        throw ValidationException::withMessages(['file' => 'The file could not be uploaded. Please try again.']);
                    }
                    $imagePath = $s;
                    $input['file'] = $imagePath;
                    $input['type'] = 'audio';

                    $audio = new VIDEOSTREAM;
                    $audio->load($request->file('file'));
                    $input['file_duration'] = ($audio->getDuration());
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
                    if ($s === false) {
                        throw ValidationException::withMessages(['file' => 'The file could not be uploaded. Please try again.']);
                    }
                    $imagePath = $s;
                    $input['file'] = $imagePath;
                    $input['type'] = 'video';
                    $audio = new VIDEOSTREAM;
                    $audio->load($request->file('file'));
                    $input['file_duration'] = ($audio->getDuration());
                } else {
                    throw ValidationException::withMessages(['file' => 'Invalid File']);
                }
            }
            foreach ($this->locales as $locale) {
                if (!empty($request->file($locale . '_lyrics'))) {
                    $file_extension = $request->file($locale . '_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension, ['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file($locale . '_lyrics'));
                        $imagePath = $s;
                        $input[$locale . '_lyrics'] = $imagePath;
                        $content = file_get_contents(config('app.cdn_url') . $imagePath);
                        $input[$locale . '_lyrics_time'] = getTimeByLyrics($content);
                    } else {
                        session()->flash('alert-danger', 'Invalid File');
                        $validator = $request->validator->errors()->add('en_lyrics', ' The ' . $locale . ' lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                    }
                }
            }
            $data->update($input);
            $data->refresh()->load('chapter');

            $notificationData = json_encode([
                'chapter_id' => $data->chapter_id,
                'reciter_chapter_id' => $data->id,
                'reciter_id' => $data->reciter_id,
            ]);
            $message = $this->getChapterUpdateNotificationMessage($data);
            $users = User::pluck('id')->toArray();

            foreach ($users as $user) {
                $notification = new Notification();
                $notification->user_id = $user;
                $notification->sender_id = 1;
                $notification->type = 'CHAPTER_UPDATE';
                $notification->title = $message['title'];
                $notification->message = $message['description'];
                $notification->data = $notificationData;
                $notification->save();
            }

            PushNotification::NotifyAll($users, $message, $notificationData, 'CHAPTER_UPDATE');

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
            'locales' => config('translatable.locales'),
            'id' => encrypt($id),
        ];
        return view('reciter::reciter_chapter.view', $sdata);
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

    private function getChapterUpdateNotificationMessage(ReciterChapter $data): array
    {
        $chapterName = $data->chapter
            ? ($data->chapter->translate('en')?->title ?? 'Chapter')
            : 'Chapter';

        return [
            'title' => 'Chapter Updated',
            'description' => 'The files for Surah "' . $chapterName . '" have been updated. Please reload',
        ];
    }
}
