<?php

namespace Modules\Faq\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Faq\Http\Requests\FaqRequest;
use Illuminate\Http\Request;
use Modules\Faq\Services\FaqService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

class FaqController extends Controller
{

    public $pageUrl = "faq";
    public $pageTitle = 'Admin | Manage';
    public $langPath = "faq";
    public array $sortable_columns = [];

    public function __construct(private readonly FaqService $service)
    {
        $this->middleware('permission:view-faq', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-faq', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-faq', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-faq', ['only' => ['destroy']]);

        $this->sortable_columns = [
            0 => 'id',
            1 => 'title',
            1 => 'title',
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
            $role_id = $request->input('role_id');
            $locale = app()->getLocale();
            $titleColumn = $locale . '_title';
            $descriptionColumn = $locale . '_description';

            if (!Schema::hasColumn('faqs', $titleColumn)) {
                $titleColumn = 'en_title';
            }
            if (!Schema::hasColumn('faqs', $descriptionColumn)) {
                $descriptionColumn = 'en_description';
            }

            $locale = app()->getLocale();
            $titleColumn = $locale . '_title';
            $descriptionColumn = $locale . '_description';

            if (!Schema::hasColumn('faqs', $titleColumn)) {
                $titleColumn = 'en_title';
            }
            if (!Schema::hasColumn('faqs', $descriptionColumn)) {
                $descriptionColumn = 'en_description';
            }

            $sortable_columns = $this->sortable_columns;
            $totaldata = $this->service->getPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response = $this->service->getPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)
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
                $u['title'] = isset($value->{$titleColumn}) ? Str::limit($value->{$titleColumn}, 50) : '-';
                $u['description'] = Str::words($value->{$descriptionColumn} ?? '', 50);
                $u['title'] = isset($value->{$titleColumn}) ? Str::limit($value->{$titleColumn}, 50) : '-';
                $u['description'] = Str::words($value->{$descriptionColumn} ?? '', 50);
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                //$u['actions'] .= createDeleteAction($this->pageUrl . '.destroy', ['id' => encrypt($value->id)], $this->pageUrl . '.index');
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
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('faq::index', $data);
    }

    public function create(Request $request)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ];
        return view('faq::create', $data);
    }

    public function store(FaqRequest $request)
    {
        $input = $request->all();
        $message = [
            'en_title' => 'The title field required.',
            'ar_title' => 'The title field required.',
            'en_description' => 'The description field required.',
            'ar_description' => 'The description field required.',
        ];

        try {
            $this->service->create($input);

            session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirect()->route(routeUser($this->pageUrl . '.index'));
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function edit($id)
    {
        $id = decrypt($id);

        $datas = $this->service->findById($id);
        $data = [
            'page_title' => 'Admin | Update  ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ];
        return view('faq::edit', $data);
    }

    public function update(FaqRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->all();

        try {
            $this->service->update($id, $input);

            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirect()->route(routeUser($this->pageUrl . '.index'));
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', trans('admin_lang.something_went_wrong'));
            return redirect()->back();
        }
    }

    public function updateStatus(Request $request)
    {
        $id = $request->id;
        try {
            $this->service->updateStatus($id, $request->status);
            return response(['label' => 'Status Change', 'msg' => trans("admin_lang.status_update_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => trans("admin_lang.status_update_failed"), 'status' => 'failed']);
        }
    }

    public function destroy($id)
    {
        $id = decrypt($id);
        try {
            $this->service->delete($id);
            return response(['label' => 'Record Delete', 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => trans("admin_lang.something_went_wrong"), 'status' => 'failed']);
        }
    }
}
