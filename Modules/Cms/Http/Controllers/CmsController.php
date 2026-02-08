<?php

namespace Modules\Cms\Http\Controllers;

use Modules\Cms\Entities\Cms;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Modules\Cms\Http\Requests\CmsRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

class CmsController extends Controller
{

    public $pageUrl = "cms";
    public $langPath = "cms";

    public Cms $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->Models = new Cms();
        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_title',
            2 => 'en_description',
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

            $totaldata = $this->Models->getModel($limit, $start, $search, $this->sortable_columns[$orderby], $order)->count();
            $response = $this->Models->getModel($limit, $start, $search, $this->sortable_columns[$orderby], $order)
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
                $u['title'] = Str::words(ucfirst($value->title));
                $u['description'] = Str::words($value->content, 40);
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                //$u['actions'] .= createDeleteAction($this->pageUrl . '.delete', ['id' => encrypt($value->id)], $this->pageUrl . '.index');
                $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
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
            'pagePath' => $this->pageUrl,
            'langPath' => $this->langPath,
            'page_title' => 'Admin | Manage ' . ucwords(trans('admin_lang.' . $this->langPath)),
        ];
        return view('cms::index', $data);
    }

    public function create(Request $request)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords(trans('admin_lang.' . $this->langPath)),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ];
        return view('cms::create', $data);
    }

    public function store(CmsRequest $request)
    {
        $input = $request->all();
        $data = new $this->Models;

        $input['slug'] = Str::slug($input['en']['title'] ?? '', '-');
        $data->create($input);

        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirect()->route(routeUser($this->pageUrl . '.index'));
    }

    public function edit($id)
    {
        $id = decrypt($id);
        $datas = Cms::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | Update  ' . ucwords(trans('admin_lang.' . $this->langPath)),
            'sdata' => $datas,
            'pagePath' => $this->pageUrl,
            "langPath" => $this->langPath,
        ];

        return view('cms::edit', $data);
    }

    public function update(CmsRequest $request, $id)
    {
        $id = decrypt($id);
        $data = Cms::where('id', $id)->first();
        $input = $request->all();

        try {
            $currentEnTitle = $data->translate('en')?->title ?? '';
            $newEnTitle = $input['en']['title'] ?? '';

            if ($currentEnTitle != $newEnTitle) {
                $input['slug'] = Str::slug($newEnTitle, '-');
            }
            $data->update($input);
            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirect()->route(routeUser($this->pageUrl . '.index'));
        } catch (ModelNotFoundException $e) {
            $message = trans("admin_lang.record_update_failed");
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function show(Request $request)
    {
        $id = decrypt($request->id);
        $datas = Cms::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | View  ' . ucwords(trans('admin_lang.' . $this->langPath)),
            'sdata' => $datas,
            'pagePath' => $this->pageUrl,
            "langPath" => $this->langPath,
        ];
        return view('cms::view', $data);
    }

    public function updateStatus(Request $request)
    {
        $id = $request->id;
        try {
            $data = Cms::findOrFail($id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => 'Record Update', 'msg' => trans("admin_lang.status_update_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', trans("admin_lang.status_update_failed"));
        }
    }

    public function destroy($id)
    {
        $id = decrypt($id);
        try {
            $data = Cms::findOrFail($id);
            $data->delete();
            return response(['label' => 'Record Delete', 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => trans("admin_lang.something_went_wrong"), 'status' => 'failed']);
        }
    }
}
