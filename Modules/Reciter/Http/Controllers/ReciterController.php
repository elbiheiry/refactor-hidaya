<?php

namespace Modules\Reciter\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Notification\Entities\Notification;
use Modules\User\Entities\User;
use Modules\Notification\Lib\PushNotification;
use Modules\Reciter\Entities\Reciter;
use Modules\Reciter\Http\Requests\ReciterRequest;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\{Auth, Storage, Validator};

class ReciterController extends Controller
{
    public $pageUrl = "reciter";
    public $langPath = "reciter";
    public $pageTitle = 'Admin | Manage';
    public Reciter $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-reciter', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-reciter', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-reciter', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-reciter', ['only' => ['destroy']]);

        $this->Models = new Reciter();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'id',
            2 => 'created_at'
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
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortColumn, $order)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortColumn, $order)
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
        return view('reciter::reciter.index', $data);
    }

    public function create(Request $request)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'regions' => []
        ];
        return view('reciter::reciter.create', $data);
    }

    public function store(ReciterRequest $request)
    {
        $input = $request->except('image');
        $message = [];
        try {
            $data = new $this->Models;

            $input['is_favourite'] = $request->is_favourite ?? 0;
            $input['status'] = 1;
            if (!empty($request->file('image'))) {
                $extension = $request->file('image')->getClientOriginalExtension();
                $size = getimagesize($request->file('image'));
                if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'reciters';
                    $s = Storage::put($imagePath, $request->file('image'));
                    $input['image'] = $s;
                }
            }
            $data->create($input);
            $name = $input['en']['title'] ?? '';
            $message = ["title" => "New Reciter added", "description" => "Hey, new reciter $name has been added by admin, it's good time to check his profile."];
            $users = User::withoutGlobalScopes()->pluck('id')->toArray();
            foreach ($users as $user) {
                $notification = new Notification();
                $notification->user_id = $user;
                $notification->sender_id = 1;
                $notification->type = 'RECITER_ADD';
                $notification->title = $message['title'];
                $notification->message = $message['description'];
                $notification->data = '';
                $notification->save();
            }
            PushNotification::adminNotifyAll($message, '', 'RECITER_ADD');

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
        return view('reciter::reciter.edit', $data);
    }

    public function update(ReciterRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->except('image');
        $message = [];

        try {
            $data = $this->Models::where(['id' => $id])->first();
            if (!isset($data)) {
                $data = new $this->Models;
            }
            $input['is_favourite'] = $request->is_favourite ?? 0;
            if (!empty($request->file('image'))) {
                $extension = $request->file('image')->getClientOriginalExtension();
                $size = getimagesize($request->file('image'));
                if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'reciters';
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
        return view('reciter::reciter.view', $sdata);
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
        // Commented out in original
    }
}
