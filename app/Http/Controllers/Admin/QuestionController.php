<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Question\QuestionRequest;
use App\Models\{Question, Quiz};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\{Auth, Storage};

class QuestionController extends Controller
{
    public $pageUrl = "question";
    public $langPath = "question";
    public $pageTitle = 'Admin | Manage';
    public Question $Models;
    public array $sortable_columns = [];
    public array $que_type = [];

    public function __construct()
    {
        $this->Models = new Question();
        $this->que_type = ['FILL_BLANK' => 'Fill in the Blank', 'AUDIO' => 'Audio', 'SINGLE_CHOICE' => 'Objective/Single Choice', 'SET_SEQUENCE' => 'Set Sequence'];
        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_title',
            2 => 'type',
            3 => 'duration',
            4 => 'created_at'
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
                $u['question'] = $value->en_question;
                $u['type'] = $this->que_type[$value->type];
                $u['quiz'] = $value->quiz->en_title;
                // $u['image'] = '<img src="'.$value->image.'" width="80">';
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    // $u['actions'] .= '<a href="javascript:void(0)" 
                    // class="btn btn-xs btn-danger delete-cat" 
                    // title="' . __('admin_lang.delete') . 
                    // '" data-msg="' . __('admin_lang.delete_msg') . 
                    // '" data-route="' . routeUser($this->pageUrl . '.delete', ['id' => encrypt($value->id)]) . 
                    // '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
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
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request)
    {
        $quezzes = Quiz::orderBy('en_title')->pluck('en_title', 'id')->toArray();
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'que_types' => $this->que_type,
            'quezzes' => $quezzes,
        ];
        return view('admin.' . $this->pageUrl . '.create', $data);
    }

    public function store(QuestionRequest $request)
    {
        $input = $request->all();
        $message = [
            // 'file.required_if' => "The file field is required.",
            //'en_question.required_if' => "The en question field is required.",
            //'ar_question.required_if' => "The ar question field is required.",
        ];

        try {
            $inputs = $request->all();
            $data = new $this->Models;
            $inputs['status'] = 1;
            if ($input['type'] == "AUDIO") {
                if (!empty($request->file('file'))) {
                    $file_extension = $request->file('file')->getClientOriginalExtension();
                    if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'MP4', 'mp4', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'quiz';
                        $s = Storage::put($imagePath, $request->file('file'));
                        $inputs['file'] = $s;
                    }
                }
            }
            $data->create($inputs);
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
        $quezzes = Quiz::orderBy('en_title')->pluck('en_title', 'id')->toArray();
        $datas = $this->Models::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'que_types' => $this->que_type,
            'quezzes' => $quezzes,
        ];
        return view('admin.' . $this->pageUrl . '.edit', $data);
    }

    public function update(QuestionRequest $request, $id)
    {
        $message = [
            //'title.required' => trans('validate.title_required'),
        ];

        try {
            $id = decrypt($id);
            $inputs = $request->all();
            $data = $this->Models::where(['id' => $id])->first();
            if (!isset($data)) {
                $data = new $this->Models;
            }
            $inputs['status'] = 1;
            if ($inputs['type'] == "AUDIO") {
                if (!empty($request->file('file'))) {
                    $file_extension = $request->file('file')->getClientOriginalExtension();
                    if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'MP4', 'mp4', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'quiz';
                        $s = Storage::put($imagePath, $request->file('file'));
                        $inputs['file'] = $s;
                    }
                }
            }
            $data->update($inputs);
            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function show($id)
    {
        $id = decrypt($id);
        $category = $this->Models::with('quiz')->findOrFail($id);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'id' => encrypt($id),
            'que_types' => $this->que_type,
        ];
        return view('admin.' . $this->pageUrl . '.view', $sdata);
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
        // $id = decrypt($request->id);
        // try {
        //     $data = $this->Models::findOrFail($id);
        //     $data->delete();
        //     return response(['label'=>trans('admin_lang.record_delete'),'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        // } catch (ModelNotFoundException $e) {
        //     return response(['label'=>trans('admin_lang.error'),'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        // }
    }
}
