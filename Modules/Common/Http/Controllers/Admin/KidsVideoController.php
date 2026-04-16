<?php

namespace Modules\Common\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kids\KidsVideoRequest;
use App\Lib\VIDEOSTREAM;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Storage};
use Illuminate\View\View;
use Modules\Music\Entities\MusicAlbum as EntitiesMusicAlbum;
use Modules\Music\Entities\Song as EntitiesSong;
use Modules\Reciter\Entities\Reciter;

class KidsVideoController extends Controller
{
    public $pageUrl          = "kids-videos";
    public $langPath         = "kids-videos";
    public $pageTitle        = 'Admin | Manage';
    public $Models           = null;
    public $sortable_columns = [
        0 => 'id',
        1 => 'en_title',
        3 => 'created_at',
    ];

    public function __construct()
    {
        $this->Models = new EntitiesSong();
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $limit            = $request->input('length');
            $start            = $request->input('start');
            $search           = $request['search']['value'];
            $orderby          = $request['order']['0']['column'];
            $order            = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw             = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $totaldata        = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)->forKids()->count();
            $response         = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)
                ->forKids()
                ->offset($start)
                ->limit($limit)
                ->get();

            if (!$response) {
                $data   = [];
                $paging = [];
            } else {
                $data   = $response;
                $paging = $response;
            }

            $datas = array();
            $i     = 1;
            foreach ($data as $value) {
                $u['DT_RowId']   = $start + $i;
                $u['title']      = $value->en_title;
                $u['image']      = '<img src="' . $value->image . '" width="80">';
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status']     = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions']    = '<div class="btn-group" role="group" aria-label="User Actions">';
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
                "draw"            => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal"    => intval($totaldata),
                "data"            => $datas,
            ];
            return $return;
        }
        $data = [
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view("admin.{$this->pageUrl}.index", $data);
    }

    public function create(): View
    {
        return view("admin.{$this->pageUrl}.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'categories' => EntitiesMusicAlbum::whereStatus(true)->whereForKids(true)->listsTranslations('title')->pluck('title', 'id')->toArray(),
            'reciters'   => Reciter::where('status', 1)->listsTranslations('title')->pluck('title', 'id')->toArray(),
            'regions'    => [],
        ]);
    }

    public function store(KidsVideoRequest $request)
    {
        $inputs = $request->all();

        $data                 = new $this->Models;

        $inputs['reciter_id']     = $request->reciter_id ?? 0;
        $inputs['status']         = true;

        if (
            $request->hasFile('image') &&
            in_array($request->file('image')->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])
        ) {
            $inputs['image'] = Storage::put('songs', $request->file('image'));
        }

        if (
            $request->hasFile('file') &&
            in_array(
                $request->file('file')->getClientOriginalExtension(),
                ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2']
            )
        ) {
            $inputs['type'] = 'video';
            $inputs['file'] = Storage::put('songs', $request->file('file'));
        }
        $data->create($inputs);
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function edit($id): View
    {
        return view("admin.{$this->pageUrl}.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata'      => $this->Models::findOrFail(decrypt($id)),
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'categories' => EntitiesMusicAlbum::whereStatus(true)->whereForKids(true)->listsTranslations('title')->pluck('title', 'id'),
            'reciters'   => Reciter::whereStatus(true)->listsTranslations('title')->pluck('title', 'id'),
        ]);
    }

    public function update(KidsVideoRequest $request, $id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
        } catch (ModelNotFoundException) {
            session()->flash('alert-danger', []);
            return redirect()->back();
        }

        $inputs = $request->all();

        $inputs['reciter_id']     = $request->reciter_id ?? 0;

        if (
            $request->hasFile('image') &&
            in_array($request->file('image')->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])
        ) {
            $inputs['image'] = Storage::put('songs', $request->file('image'));
        }

        if (
            $request->hasFile('file') &&
            in_array(
                $request->file('file')->getClientOriginalExtension(),
                ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'mpeg-2', 'MPEG-2', 'flv', 'FLV']
            )
        ) {
            $inputs['type'] = 'video';
            $inputs['file'] = Storage::put('songs', $request->file('file'));

            $audio = new VIDEOSTREAM;
            $audio->load($request->file('file'));
            $inputs['duration'] = $audio->getDuration();
        }
        $data->update($inputs);
        session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function show($id): View
    {
        return view("admin.{$this->pageUrl}.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath'   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'category'   => $this->Models::findOrFail(decrypt($id)),
            'locales'    => config('translatable.locales'),
            'id'         => encrypt($id),
        ]);
    }

    public function updateStatus(Request $request)
    {
        try {
            $data = $this->Models::findOrFail($request->id)->status = $request->status;
            $data->save();
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy($id)
    {
        try {
            $this->Models::findOrFail(decrypt($id))->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
