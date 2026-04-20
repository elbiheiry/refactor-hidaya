<?php

namespace Modules\Radio\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Modules\Radio\Http\Requests\TimeSlotRequest;
use Modules\Radio\Services\RadioService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class TimeSlotController extends Controller
{

    public $pageUrl = "timeslots";
    public $langPath = "timeslots";
    public $pageTitle = 'Admin | Manage';
    public array $sortable_columns = [];

    public function __construct(private readonly RadioService $service)
    {
        $this->sortable_columns = [
            0 => 'id',
            1 => 'title',
            3 => 'created_at',
        ];
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = (int)($request->input('order.0.column', 0));
            $order = strtolower((string)$request->input('order.0.dir', 'desc'));
            $order = in_array($order, ['asc', 'desc'], true) ? $order : 'desc';
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $sortColumn = $sortable_columns[$orderby] ?? 'created_at';
            $totaldata = $this->service->getTimeSlotsPaginated($limit, $start, $search, $sortColumn, $order)->count();
            $response = $this->service->getTimeSlotsPaginated($limit, $start, $search, $sortColumn, $order)
                ->offset($start)
                ->limit($limit)
                ->get();
            if (!$response) {
                $data = [];
            } else {
                $data = $response;
            }

            $datas = array();
            $i = 1;
            foreach ($data as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['title'] = $value->title;
                $u['start_time'] = $value->start_time;
                $u['end_time'] = $value->end_time;
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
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
        return view('radio::timeslots.index', $data);
    }

    public function create(Request $request)
    {
        $tenants = Tenant::pluck('name', 'id')->toArray();
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'tenants' => $tenants,
        ];
        return view('radio::timeslots.create', $data);
    }

    public function store(TimeSlotRequest $request)
    {
        $input = $request->except(['tenant_ids']);
        $tenantIds = collect($request->input('tenant_ids', [$request->input('tenant_id')]))
            ->filter()
            ->unique()
            ->values()
            ->all();
        try {
            $this->service->createTimeSlotForTenants($input, $tenantIds);
            session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', trans("admin_lang.something_went_wrong"));
            return redirect()->back();
        }
    }

    public function edit($id)
    {
        $id = decrypt($id);
        $datas = $this->service->findTimeSlotById($id);
        $tenants = Tenant::pluck('name', 'id')->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'tenants' => $tenants,
        ];
        return view('radio::timeslots.edit', $data);
    }

    public function update(TimeSlotRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->except([]);
        try {
            $this->service->updateTimeSlot($id, $input);
            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (ModelNotFoundException $e) {
            session()->flash('alert-danger', trans("admin_lang.something_went_wrong"));
            return redirect()->back();
        }
    }

    public function show(Request $request, $id)
    {
        $id = decrypt($id);
        $category = $this->service->findTimeSlotById($id);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'locales' => config('translatable.locales'),
            'id' => encrypt($id),
        ];
        return view('radio::timeslots.view', $sdata);
    }

    public function destroy(Request $request)
    {
        $id = decrypt($request->id);

        try {
            $this->service->deleteTimeSlot($id);
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
