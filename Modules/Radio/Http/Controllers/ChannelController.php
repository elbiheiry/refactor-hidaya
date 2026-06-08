<?php

namespace Modules\Radio\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Modules\Radio\Http\Requests\ChannelRequest;
use Modules\Radio\Entities\Channel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ChannelController extends Controller
{
    public $pageUrl = "channel";
    public $langPath = "channel";
    public $pageTitle = 'Admin | Manage';
    public Channel $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->Models = new Channel();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_name',
            3 => 'created_at'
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
                $u['name'] = $value->name;
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['updated_at'] = $value->updated_at->format('M d, Y');
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= "<a href=" . routeUser('playlist.index', [$value->playlist_id]) . " title=" . trans('admin_lang.playlist') . " class=\"btn btn-xs btn-success\" >
                                <i class=\"fas fa-eye\"></i> </a>";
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
        return view('radio::channel.index', $data);
    }

    public function store(ChannelRequest $request)
    {
        $input = $request->except(['image', 'tenant_ids']);
        $tenantIds = collect($request->input('tenant_ids', [$request->input('tenant_id')]))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $message = [
            //'title.required' => trans('validate.title_required'),
            //'image.required' => trans('validate.image_required'),
        ];
        try {
            $extension = $request->file('image')->getClientOriginalExtension();
            $size = getimagesize($request->file('image'));
            if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                $fileNameExt = time();
                $fileName = $fileNameExt . '.' . $extension;
                $imagePath = 'channels';
                $s = Storage::put($imagePath, $request->file('image'));
                $input['image'] = $s;
            }
            foreach ($tenantIds as $tenantId) {
                $this->Models->create(array_merge($input, ['tenant_id' => $tenantId]));
            }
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

        $datas = $this->Models::withoutGlobalScopes()->where('id', $id)->first();
        $tenants = Tenant::query()->where('status', 1)->pluck('name', 'id')->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'tenants' => $tenants,
        ];
        return view('radio::channel.edit', $data);
    }

    public function update(ChannelRequest $request, $id)
    {
        $id = decrypt($id);
        $input = $request->except('image');
        $message = [
            //'title.required' => trans('validate.title_required'),
        ];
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
                    $imagePath = 'channels';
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
        return view('radio::channel.view', $sdata);
    }
}
