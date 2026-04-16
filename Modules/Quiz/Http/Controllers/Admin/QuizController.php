<?php

namespace Modules\Quiz\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Quiz\Http\Requests\Quiz\QuizRequest;
use Modules\Quiz\Entities\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\{Auth, Storage};

class QuizController extends Controller
{
    public $pageUrl = "quiz";
    public $langPath = "quiz";
    public $pageTitle = 'Admin | Manage';
    public Quiz $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-quiz', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-quiz', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-quiz', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-quiz', ['only' => ['destroy']]);

        $this->Models = new Quiz();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'id',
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
                $u['title'] = $value->title;
                $u['type'] = $value->type;
                $u['duration'] = $value->duration;
                // $u['image'] = '<img src="'.$value->image.'" width="80">';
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
                "data" => $datas
            ];
            return $return;
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('quiz::quiz.index', $data);
    }

    public function create(Request $request)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'regions' => []
        ];
        return view('quiz::quiz.create', $data);
    }

    public function store(QuizRequest $request)
    {
        $input = $request->except('image');
        $message = [];
        try {
            $data = new $this->Models;

            $input['status'] = 1;
            if (!empty($request->file('image'))) {
                $extension = $request->file('image')->getClientOriginalExtension();
                $size = getimagesize($request->file('image'));
                if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'quiz';
                    $s = Storage::put($imagePath, $request->file('image'));
                    $input['image'] = $s;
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
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ];
        return view('quiz::quiz.edit', $data);
    }

    public function update(QuizRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->except('image');
        $message = [];
        try {
            $data = $this->Models::where(['id' => $id])->first();
            if (!isset($data)) {
                $data = new $this->Models;
            }

            if (!empty($request->file('image'))) {
                $extension = $request->file('image')->getClientOriginalExtension();
                $size = getimagesize($request->file('image'));
                if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'quiz';
                    $s = Storage::put($imagePath, $request->file('image'));
                    $input['image'] = $s;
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

    public function show($id)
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
        return view('quiz::quiz.view', $sdata);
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
        // Implementation if needed
    }
}
