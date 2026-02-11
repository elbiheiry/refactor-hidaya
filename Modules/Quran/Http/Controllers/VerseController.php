<?php

namespace Modules\Quran\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Quran\Http\Requests\VerseRequest;
use Modules\Quran\Entities\{Chapter, Verse};
use Modules\Reciter\Entities\Reciter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Validator, Auth};
use Illuminate\Database\Eloquent\ModelNotFoundException;

class VerseController extends Controller
{
    public $pageUrl = "verse";
    public $langPath = "verse";
    public $pageTitle = 'Admin | Manage';
    public Verse $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-verse', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-verse', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-verse', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-verse', ['only' => ['destroy']]);

        $this->Models = new Verse();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'id',
            3 => 'created_at'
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
                $u['title'] = $value->title;
                $u['chapter'] = @$value->chapter->title;
                //$fileExt = \File::extension($value->file);
                //$u['file'] = '<audio controls><source src="'.$value->file.'" type="audio/'.$fileExt.'">Your browser does not support the audio element.</audio>';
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
        } else {
            $chapters = Chapter::with('translations')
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
            'chapters' => $chapters,
        ];
        return view('quran::verse.index', $data);
    }

    public function create(Request $request)
    {
        $categories = Chapter::where('status', 1)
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
            'categories' => $categories,
            'reciters' => $reciters,
            'regions' => []
        ];
        return view('quran::verse.create', $data);
    }

    public function store(VerseRequest $request)
    {
        $input = $request->except([]);
        $message = [
            //'title.required' => trans('validate.title_required'),
            //'image.required' => trans('validate.image_required'),
        ];
        try {
            $data = new $this->Models;

            $input['status'] = 1;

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
        $categories = Chapter::where('status', 1)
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
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $categories,
            'reciters' => $reciters,
        ];
        return view('quran::verse.edit', $data);
    }

    public function update(VerseRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->except([]);

        $message = [
            //'title.required' => trans('validate.title_required'),
        ];
        try {
            $data = $this->Models::where('id', $id)->first();
            if (!isset($data)) {
                $data = new $this->Models;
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
        return view('quran::verse.view', $sdata);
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

    public function destroy($id)
    {
        $id = decrypt($id);
        try {
            $data = $this->Models::findOrFail($id);
            $data->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
